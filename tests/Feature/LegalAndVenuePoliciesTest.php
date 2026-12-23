<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\Turf;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalAndVenuePoliciesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function turf(): Turf
    {
        return Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
    }

    private function ownerUser(): User
    {
        return User::where('email', 'owner@turfsaas.test')->firstOrFail();
    }

    public function test_platform_legal_pages_render_and_are_linked_from_the_footer(): void
    {
        $this->get(route('legal.terms'))->assertOk()->assertSee('Terms &amp; Conditions', false)->assertSee('Grievance officer');
        $this->get(route('legal.privacy'))->assertOk()->assertSee('Privacy Policy')->assertSee('Digital Personal Data Protection Act');
        $this->get(route('legal.refund'))->assertOk()->assertSee('Refund &amp; Return Policy', false)->assertSee('5–7 working days');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.refund'), false);
    }

    public function test_owner_can_open_the_policy_editor_but_customers_cannot(): void
    {
        $this->actingAs($this->ownerUser())
            ->get(route('owner.policies.edit'))
            ->assertOk()
            ->assertSee('Venue policies')
            ->assertSee('quill@2.0.3', false)
            ->assertSee('name="terms_conditions"', false)
            ->assertSee('name="privacy_policy"', false)
            ->assertSee('name="refund_policy"', false);

        $customer = User::where('email', 'customer@turfsaas.test')->firstOrFail();
        $response = $this->actingAs($customer)->get(route('owner.policies.edit'));
        $this->assertContains($response->status(), [302, 403]);
    }

    public function test_saving_policies_sanitizes_html_and_tracks_update_time(): void
    {
        $owner = $this->ownerUser()->owner;

        $this->actingAs($this->ownerUser())
            ->from(route('owner.policies.edit'))
            ->put(route('owner.policies.update'), [
                'terms_conditions' => '<h2>Booking rules</h2><p onclick="steal()">Arrive <strong>early</strong>.</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src=x onerror=alert(1)>',
                'privacy_policy' => '<p><br></p>',
                'refund_policy' => '<p>Full refund up to 6 hours before.</p>',
            ])
            ->assertRedirect(route('owner.policies.edit'))
            ->assertSessionHas('success');

        $owner->refresh();
        $this->assertStringContainsString('<h2>Booking rules</h2>', $owner->terms_conditions);
        $this->assertStringContainsString('<strong>early</strong>', $owner->terms_conditions);
        $this->assertStringNotContainsString('<script', $owner->terms_conditions);
        $this->assertStringNotContainsString('onclick', $owner->terms_conditions);
        $this->assertStringNotContainsString('javascript:', $owner->terms_conditions);
        $this->assertStringNotContainsString('<img', $owner->terms_conditions);
        $this->assertNotNull($owner->terms_updated_at);

        // An empty editor means "use the standard policy".
        $this->assertNull($owner->privacy_policy);
        $this->assertNull($owner->privacy_updated_at);
        $this->assertSame('<p>Full refund up to 6 hours before.</p>', $owner->refund_policy);
    }

    public function test_public_policy_page_shows_owner_text_or_the_standard_template(): void
    {
        $turf = $this->turf();
        $owner = $turf->owner;
        $owner->update(['refund_policy' => '<p>Custom refund rules for our venue.</p>', 'refund_updated_at' => now()]);

        $this->get(route('venue.policy', ['owner' => $owner->slug, 'policy' => 'refund-policy', 'venue' => $turf->slug]))
            ->assertOk()
            ->assertSee('Custom refund rules for our venue.')
            ->assertSee('Back to ' . $turf->name)
            ->assertDontSee('uses the standard');

        // Not written yet -> standard template filled with the owner's details.
        $this->get(route('venue.policy', ['owner' => $owner->slug, 'policy' => 'terms']))
            ->assertOk()
            ->assertSee('uses the standard')
            ->assertSee(e($owner->business_name), false)
            ->assertSee('noindex', false);

        $this->get('/venues/' . $owner->slug . '/shipping')->assertNotFound();
    }

    public function test_policy_pages_of_owners_without_a_live_venue_are_hidden_from_the_public(): void
    {
        $owner = $this->ownerUser()->owner;
        Turf::where('owner_id', $owner->id)->update(['status' => 'pending']);

        $url = route('venue.policy', ['owner' => $owner->slug, 'policy' => 'terms']);
        $this->get($url)->assertNotFound();
        $this->actingAs($this->ownerUser())->get($url)->assertOk();
    }

    public function test_venue_footer_and_booking_page_link_to_the_owner_policies(): void
    {
        $turf = $this->turf();
        $termsUrl = route('venue.policy', ['owner' => $turf->owner->slug, 'policy' => 'terms', 'venue' => $turf->slug]);
        $refundUrl = route('venue.policy', ['owner' => $turf->owner->slug, 'policy' => 'refund-policy', 'venue' => $turf->slug]);

        $this->get(route('turfs.show', $turf))
            ->assertOk()
            ->assertSee(e($termsUrl), false)
            ->assertSee(e($refundUrl), false);

        $this->get(route('turfs.book', $turf))
            ->assertOk()
            ->assertSee('By holding slots, you agree to', false)
            ->assertSee(e($refundUrl), false)
            ->assertSee(route('legal.terms'), false);
    }

    public function test_every_policy_key_has_a_standard_template(): void
    {
        $owner = $this->turf()->owner;
        $service = app(\App\Services\OwnerPolicyService::class);

        foreach (array_keys(Owner::POLICIES) as $key) {
            $html = $service->defaultHtml($owner, $key);
            $this->assertStringContainsString('<h2>', $html);
            // Templates must survive the sanitizer unchanged in meaning (no stripped headings).
            $this->assertStringContainsString('<h2>', app(\App\Support\PolicyHtmlSanitizer::class)->clean($html));
        }
    }
}
