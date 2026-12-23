<?php

namespace Tests\Feature;

use App\Models\PaymentGatewaySetting;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('role', 'admin')->firstOrFail();
    }

    public function test_split_screen_login_and_register_pages_render_for_free_single_commission_signup(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('turf-auth-hero.svg')
            ->assertSee('Sign in to your account');

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('FREE ₹0')
            ->assertSee('₹49 Verify')
            ->assertSee('Turf Owner')
            ->assertDontSee('Free Starter')
            ->assertDontSee('Starter Base')
            ->assertDontSee('Growth Services')
            ->assertDontSee('Pro Scale')
            ->assertDontSee('₹999')
            ->assertDontSee('₹2,499');
    }

    public function test_admin_can_view_all_admin_pages(): void
    {
        $targetUser = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.users.show', $targetUser))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.users.edit', $targetUser))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.roles.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.turfs.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.payment-gateway.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.transactions.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.payouts.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.activity-logs.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.contact-messages.index'))->assertStatus(200);

        // Subscription & Plan SaaS billing routes removed in commission-only mode
        $this->actingAs($this->admin)->get('/admin/plans')->assertStatus(404);
        $this->actingAs($this->admin)->get('/admin/subscriptions')->assertStatus(404);
    }

    public function test_admin_can_create_edit_toggle_and_soft_delete_users(): void
    {
        $createRes = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Karan Patel',
            'email' => 'karan.owner@example.com',
            'phone' => '9898011223',
            'role' => 'owner',
            'business_name' => 'Striker Box Cricket',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ]);

        $createRes->assertRedirect(route('admin.users.index'));
        $created = User::where('email', 'karan.owner@example.com')->firstOrFail();
        $this->assertDatabaseHas('owners', ['user_id' => $created->id, 'business_name' => 'Striker Box Cricket']);

        $this->actingAs($this->admin)->patch(route('admin.users.toggle-status', $created))->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $created))->assertRedirect(route('admin.users.index'));
        $this->assertSoftDeleted('users', ['id' => $created->id]);
    }

    public function test_admin_can_update_gateway_settings_settings_and_role_permissions(): void
    {
        $this->actingAs($this->admin)->put(route('admin.payment-gateway.update'), [
            'key_id' => 'rzp_test_demo_updated',
            'key_secret' => 'new_super_secret',
            'webhook_secret' => 'new_webhook_secret',
            'mode' => 'test',
            'is_active' => '1',
        ])->assertRedirect();

        $gw = PaymentGatewaySetting::where('provider', 'razorpay')->firstOrFail();
        $this->assertSame('rzp_test_demo_updated', $gw->key_id);
        $this->assertSame('new_super_secret', $gw->key_secret);

        $this->actingAs($this->admin)->post(route('admin.payment-gateway.test'))->assertSessionHas('success');

        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'site_name' => 'TurfSaaS',
            'company_name' => 'SaimanTech',
            'site_tagline' => 'Sports Turf SaaS',
            'footer_text' => '© 2026 SaimanTech',
            'contact_email' => 'admin@saimantech.in',
            'contact_phone' => '+91 98250 00112',
            'office_address' => 'Ahmedabad',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'timezone' => 'Asia/Kolkata',
            'gst_number' => '24AABCS1234F1Z5',
            'gst_percentage' => 18,
            'owner_signup_verification_fee' => 49,
            'platform_commission_percent' => 5,
            'convenience_fee_percent' => 2,
            'min_convenience_fee' => 20,
            'min_on_arrival_percent' => 10,
        ])->assertSessionHas('success');

        $this->assertSame('49', (string) setting('owner_signup_verification_fee'));
        $this->assertSame('5', (string) setting('platform_commission_percent'));
        $this->assertSame('20', (string) setting('min_convenience_fee'));
        $this->assertSame('10', (string) setting('min_on_arrival_percent'));

        $perm = Permission::where('slug', 'turfs.view')->firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.roles.update'), [
            'permissions' => [
                'customer' => [$perm->id],
                'owner' => [$perm->id],
            ],
        ])->assertSessionHas('success');

        $customer = User::where('role', 'customer')->firstOrFail();
        $this->assertTrue($customer->hasPermission('turfs.view'));
        $this->assertFalse($customer->hasPermission('plans.manage'));
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $ownerUser = User::where('role', 'owner')->firstOrFail();
        $customer = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($ownerUser)->get(route('admin.payouts.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.settings.index'))->assertStatus(403);
    }
}
