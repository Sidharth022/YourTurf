<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Turf;
use App\Models\TurfInquiry;
use App\Models\User;
use App\Notifications\NewContactMessageNotification;
use App\Notifications\NewTurfEnquiryNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class EnquiryFormsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function ajaxHeaders(): array
    {
        return ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
    }

    private function turf(): Turf
    {
        return Turf::where('slug', 'greenfield-sindhu-bhavan')->firstOrFail();
    }

    public function test_turf_enquiry_via_ajax_returns_json_and_notifies_the_owner(): void
    {
        $turf = $this->turf();
        $ownerUser = $turf->owner->user;

        $this->postJson(route('turfs.contact', $turf), [
            'name' => 'Siddharth Shah',
            'email' => '  Siddharth@Example.com ',
            'phone' => '+91 98250-99887',
            'message' => 'Looking to book 4 continuous hours for Sunday morning cricket.',
        ], $this->ajaxHeaders())
            ->assertCreated()
            ->assertJson(['status' => 'success', 'title' => 'Enquiry sent']);

        $inquiry = TurfInquiry::latest('id')->firstOrFail();
        $this->assertSame('siddharth@example.com', $inquiry->email);
        $this->assertSame('+919825099887', $inquiry->phone);

        $this->assertSame(1, $ownerUser->notifications()->count());
        $notification = $ownerUser->notifications()->first();
        $this->assertSame(NewTurfEnquiryNotification::class, $notification->type);
        $this->assertSame('turf_enquiry', $notification->data['kind']);
        $this->assertSame($inquiry->id, $notification->data['inquiry_id']);

        // Turf enquiries never go to the platform admin.
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_turf_enquiry_validation_errors_are_returned_as_422_json(): void
    {
        $turf = $this->turf();

        $this->postJson(route('turfs.contact', $turf), [
            'name' => 'R2',
            'email' => 'not-an-email',
            'phone' => '12ab',
            'message' => 'Too short',
        ], $this->ajaxHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'message'])
            ->assertJsonPath('errors.message.0', 'Message must be at least 10 characters.')
            ->assertJsonPath('errors.phone.0', 'Enter a valid phone number, e.g. +91 98765 43210.');

        $this->assertSame(0, TurfInquiry::count());
    }

    public function test_honeypot_blocks_bot_submissions(): void
    {
        $this->postJson(route('turfs.contact', $this->turf()), [
            'name' => 'Spam Bot',
            'email' => 'bot@example.com',
            'message' => 'Buy cheap followers now at our website!!!',
            'website' => 'https://spam.example',
        ], $this->ajaxHeaders())->assertStatus(422)->assertJsonValidationErrors(['website']);

        $this->assertSame(0, TurfInquiry::count());
    }

    public function test_non_ajax_turf_enquiry_still_redirects_with_errors(): void
    {
        $turf = $this->turf();

        $this->from(route('turfs.show', $turf))
            ->post(route('turfs.contact', $turf), ['name' => '', 'email' => 'x', 'message' => ''])
            ->assertRedirect(route('turfs.show', $turf))
            ->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_website_contact_form_saves_message_and_notifies_admins_only(): void
    {
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();

        $this->postJson(route('contact.store'), [
            'name' => 'Meera  Iyer',
            'email' => 'meera@example.com',
            'topic' => 'list_turf',
            'message' => 'I run two box cricket cages in Pune and want to list them.',
        ], $this->ajaxHeaders())
            ->assertCreated()
            ->assertJson(['status' => 'success', 'title' => 'Message sent']);

        $msg = ContactMessage::firstOrFail();
        $this->assertSame('Meera Iyer', $msg->name);
        $this->assertSame('new', $msg->status);

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(NewContactMessageNotification::class, $admin->notifications()->first()->type);
        $this->assertSame(0, $ownerUser->notifications()->count());
    }

    public function test_website_contact_form_requires_a_valid_topic(): void
    {
        $this->postJson(route('contact.store'), [
            'name' => 'Meera Iyer',
            'email' => 'meera@example.com',
            'topic' => 'hacking',
            'message' => 'This topic value is not allowed by the server.',
        ], $this->ajaxHeaders())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['topic']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_public_forms_are_rate_limited(): void
    {
        RateLimiter::clear('public-contact');

        $payload = [
            'name' => 'Meera Iyer',
            'email' => 'meera@example.com',
            'topic' => 'other',
            'message' => 'Repeated message to check the rate limit works.',
        ];

        for ($i = 0; $i < 6; $i++) {
            $this->postJson(route('contact.store'), $payload, $this->ajaxHeaders())->assertCreated();
        }

        $this->postJson(route('contact.store'), $payload, $this->ajaxHeaders())->assertStatus(429);
    }

    public function test_owner_feed_open_and_mark_all_read(): void
    {
        $turf = $this->turf();
        $ownerUser = $turf->owner->user;

        $this->postJson(route('turfs.contact', $turf), [
            'name' => 'Kabir Mehta',
            'email' => 'kabir@example.com',
            'message' => 'Enquiring about a monthly Friday night league slot.',
        ], $this->ajaxHeaders())->assertCreated();

        $feed = $this->actingAs($ownerUser)
            ->getJson(route('notifications.feed'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.kind', 'turf_enquiry')
            ->json();

        $inquiry = TurfInquiry::latest('id')->firstOrFail();

        $this->actingAs($ownerUser)
            ->get($feed['items'][0]['open_url'])
            ->assertRedirect(route('owner.enquiries.index', ['highlight' => $inquiry->id]));

        $this->assertSame(0, $ownerUser->fresh()->unreadNotifications()->count());

        // Opening the inbox from the notification marks the enquiry read.
        $this->actingAs($ownerUser)
            ->get(route('owner.enquiries.index', ['highlight' => $inquiry->id]))
            ->assertOk()
            ->assertSee('Kabir Mehta');
        $this->assertSame('read', $inquiry->fresh()->status);

        $ownerUser->notify(new NewTurfEnquiryNotification($inquiry));
        $this->actingAs($ownerUser)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson(['unread_count' => 0]);
    }

    public function test_users_cannot_open_someone_elses_notification(): void
    {
        $turf = $this->turf();
        $this->postJson(route('turfs.contact', $turf), [
            'name' => 'Kabir Mehta',
            'email' => 'kabir@example.com',
            'message' => 'Enquiring about a monthly Friday night league slot.',
        ], $this->ajaxHeaders())->assertCreated();

        $notificationId = $turf->owner->user->notifications()->firstOrFail()->id;
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();

        $this->actingAs($admin)->get(route('notifications.open', $notificationId))->assertNotFound();
    }

    public function test_owner_cannot_change_status_of_another_owners_enquiry(): void
    {
        $otherTurf = Turf::where('owner_id', '!=', $this->turf()->owner_id)->firstOrFail();
        $foreign = TurfInquiry::create([
            'turf_id' => $otherTurf->id,
            'owner_id' => $otherTurf->owner_id,
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'message' => 'Message for a different owner.',
            'status' => 'new',
        ]);

        $this->actingAs($this->turf()->owner->user)
            ->patch(route('owner.enquiries.status', $foreign), ['status' => 'archived'])
            ->assertForbidden();

        $this->assertSame('new', $foreign->fresh()->status);
    }

    public function test_admin_inbox_lists_and_opens_website_enquiries(): void
    {
        $admin = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $msg = ContactMessage::create([
            'name' => 'Arjun Rao',
            'email' => 'arjun@example.com',
            'topic' => 'pricing',
            'message' => 'Is the Free plan really free for one turf?',
            'status' => 'new',
        ]);

        $this->actingAs($admin)->get(route('admin.contact-messages.index'))
            ->assertOk()->assertSee('Arjun Rao')->assertSee('Pricing &amp; plans', false);

        $this->actingAs($admin)->get(route('admin.contact-messages.show', $msg))
            ->assertOk()->assertSee('Is the Free plan really free for one turf?');
        $this->assertSame('read', $msg->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.contact-messages.status', $msg), ['status' => 'replied'])
            ->assertRedirect();
        $this->assertSame('replied', $msg->fresh()->status);

        // Owners can't reach the admin inbox.
        $this->actingAs(User::where('email', 'owner@turfsaas.test')->firstOrFail())
            ->get(route('admin.contact-messages.index'))
            ->assertForbidden();
    }

    public function test_dashboard_shows_bell_for_owner_and_admin_but_not_customer(): void
    {
        $this->actingAs(User::where('email', 'owner@turfsaas.test')->firstOrFail())
            ->get(route('owner.dashboard'))->assertOk()->assertSee('id="ytNotifications"', false);

        $this->actingAs(User::where('email', 'admin@turfsaas.test')->firstOrFail())
            ->get(route('admin.dashboard'))->assertOk()->assertSee('id="ytNotifications"', false);

        $this->actingAs(User::where('email', 'customer@turfsaas.test')->firstOrFail())
            ->get(route('customer.dashboard'))->assertOk()->assertDontSee('id="ytNotifications"', false);
    }

    public function test_home_page_renders_ajax_contact_form(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="contact"', false)
            ->assertSee('action="'.route('contact.store').'"', false)
            ->assertSee('data-ajax-form', false);
    }
}
