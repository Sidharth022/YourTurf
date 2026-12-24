<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\Turf;
use App\Models\User;
use App\Services\OwnerProfileCompletionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerProfileCompletionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Owner $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->user = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $this->owner = $this->user->owner;
    }

    private function completion(): array
    {
        $service = app(OwnerProfileCompletionService::class);
        $service->forget($this->owner->refresh());

        return $service->for($this->owner);
    }

    private function makeIncomplete(): void
    {
        $this->owner->update([
            'phone_verified_at' => null,
            'logo' => null,
            'bio' => null,
            'pan_number' => null,
            'bank_account_number' => null,
            'terms_conditions' => null,
            'privacy_policy' => null,
            'refund_policy' => null,
        ]);
    }

    private function makeComplete(): void
    {
        $this->owner->update([
            'business_name' => 'GreenField Sports Arena',
            'email' => 'owner@turfsaas.test',
            'phone' => '9876543210',
            'address' => 'Plot 42, Sindhu Bhavan Road',
            'city' => 'Kota',
            'phone_verified_at' => now(),
            'logo' => 'owners/logos/logo.png',
            'bio' => 'Floodlit box cricket and football.',
            'pan_number' => 'ABCDE1234F',
            'bank_account_holder' => 'GreenField Sports Arena',
            'bank_account_number' => '123456789012',
            'bank_ifsc' => 'HDFC0001234',
            'terms_conditions' => '<p>Terms</p>',
            'privacy_policy' => '<p>Privacy</p>',
            'refund_policy' => '<p>Refunds</p>',
        ]);

        Turf::where('slug', 'greenfield-sindhu-bhavan')->update(['banner_image' => 'turfs/banners/pitch.jpg']);
    }

    public function test_weights_add_up_to_one_hundred(): void
    {
        $this->assertSame(100, collect($this->completion()['steps'])->sum('weight'));
    }

    public function test_percent_counts_only_finished_steps_and_points_to_the_next_one(): void
    {
        $this->makeIncomplete();
        $result = $this->completion();
        $done = collect($result['steps'])->keyBy('key');

        $this->assertFalse($done['phone_verified']['done']);
        $this->assertFalse($done['logo']['done']);
        $this->assertFalse($done['payout_details']['done']);
        $this->assertFalse($done['policies']['done']);
        $this->assertTrue($done['turf_live']['done'], 'The demo owner already has an approved turf.');

        $this->assertSame((int) collect($result['steps'])->where('done', true)->sum('weight'), $result['percent']);
        $this->assertLessThan(100, $result['percent']);
        $this->assertFalse($result['complete']);
        $this->assertNotNull($result['next']);
        $this->assertFalse($result['next']['done']);
    }

    public function test_dashboard_and_sidebar_show_progress_until_complete(): void
    {
        $this->makeIncomplete();
        $percent = $this->completion()['percent'];
        $this->actingAs($this->user);

        $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('id="profile-completion"', false)
            ->assertSee('Complete your profile')
            ->assertSee("Profile <strong>{$percent}%</strong> complete", false)
            ->assertSee('Verify your mobile number')
            ->assertSee(route('owner.wallet.index'), false)
            ->assertSee(route('owner.policies.edit'), false);

        // Other owner pages keep the sidebar meter, plus the small-screen strip.
        $this->get(route('owner.bookings.index'))
            ->assertOk()
            ->assertSee('data-profile-completion="' . $percent . '"', false)
            ->assertSee('finish setup');
    }

    public function test_complete_profile_hides_the_checklist(): void
    {
        $this->makeComplete();
        $result = $this->completion();

        $this->assertSame(100, $result['percent']);
        $this->assertTrue($result['complete']);
        $this->assertNull($result['next']);

        $this->actingAs($this->user);
        $this->get(route('owner.dashboard'))
            ->assertOk()
            ->assertDontSee('id="profile-completion"', false)
            ->assertSee('Profile 100% complete');

        $this->get(route('owner.bookings.index'))
            ->assertOk()
            ->assertDontSee('finish setup');
    }

    public function test_draft_turf_step_links_to_the_wizard_draft(): void
    {
        Turf::where('owner_id', $this->owner->id)->update(['is_draft' => true, 'status' => 'draft']);
        $draft = Turf::where('owner_id', $this->owner->id)->first();

        $step = collect($this->completion()['steps'])->firstWhere('key', 'turf_added');

        $this->assertFalse($step['done']);
        $this->assertSame(route('owner.turfs.wizard.edit', $draft), $step['url']);
        $this->assertSame('Finish draft', $step['action']);
    }
}
