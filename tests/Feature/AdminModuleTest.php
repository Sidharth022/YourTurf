<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\PaymentGatewaySetting;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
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

    public function test_split_screen_login_and_register_pages_render_with_seeded_plans(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('turf-auth-hero.svg')
            ->assertSee('Sign in to your account');

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('FREE ₹0')
            ->assertSee('Starter Base')
            ->assertSee('Growth Services')
            ->assertSee('Pro Scale')
            ->assertSee('₹499')
            ->assertSee('₹999')
            ->assertSee('₹1,999');
    }

    public function test_seeded_plans_match_saimantech_modular_pricing(): void
    {
        $starter = Plan::where('slug', 'starter-base')->firstOrFail();
        $growth = Plan::where('slug', 'growth-services')->firstOrFail();
        $pro = Plan::where('slug', 'pro-scale')->firstOrFail();

        $this->assertSame(499.0, (float) $starter->monthly_price);
        $this->assertSame(4990.0, (float) $starter->yearly_price);
        $this->assertFalse($starter->services_enabled);
        $this->assertFalse($starter->analytics_enabled);

        $this->assertSame(999.0, (float) $growth->monthly_price);
        $this->assertSame(500.0, (float) $growth->services_addon_price);
        $this->assertTrue($growth->services_enabled);
        $this->assertFalse($growth->analytics_enabled);

        $this->assertSame(1999.0, (float) $pro->monthly_price);
        $this->assertSame(1000.0, (float) $pro->analytics_leads_addon_price);
        $this->assertTrue($pro->services_enabled);
        $this->assertTrue($pro->analytics_enabled);
        $this->assertTrue($pro->leads_enabled);
    }

    public function test_admin_can_view_all_admin_pages(): void
    {
        $payment = SubscriptionPayment::firstOrFail();
        $plan = Plan::firstOrFail();
        $targetUser = User::where('role', 'customer')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.users.show', $targetUser))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.users.edit', $targetUser))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.roles.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.plans.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.plans.create'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.plans.edit', $plan))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.subscriptions.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.payment-gateway.edit'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.transactions.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.transactions.receipt', $payment))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('admin.activity-logs.index'))->assertStatus(200);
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

    public function test_admin_can_create_and_update_saas_plans(): void
    {
        $res = $this->actingAs($this->admin)->post(route('admin.plans.store'), [
            'name' => 'Enterprise Multi-City',
            'tagline' => 'All Modules + Custom Franchise Limits',
            'base_registration_price' => 200,
            'services_addon_price' => 100,
            'analytics_leads_addon_price' => 300,
            'monthly_price' => 999,
            'yearly_price' => 9999,
            'trial_days' => 14,
            'max_turfs' => 10,
            'max_grounds' => 20,
            'max_staff' => 50,
            'max_services' => 100,
            'services_enabled' => '1',
            'analytics_enabled' => '1',
            'leads_enabled' => '1',
            'is_active' => '1',
            'highlights_text' => "10 Turfs Included\nAnalytics & Leads CRM",
        ]);

        $res->assertRedirect(route('admin.plans.index'));
        $plan = Plan::where('slug', 'enterprise-multi-city')->firstOrFail();
        $this->assertSame(999.0, (float) $plan->monthly_price);
        $this->assertTrue($plan->services_enabled);
        $this->assertTrue($plan->leads_enabled);

        $this->actingAs($this->admin)->put(route('admin.plans.update', $plan), [
            'name' => 'Enterprise Franchise',
            'slug' => 'enterprise-multi-city',
            'base_registration_price' => 200,
            'services_addon_price' => 100,
            'analytics_leads_addon_price' => 300,
            'monthly_price' => 1200,
            'yearly_price' => 12000,
            'trial_days' => 14,
            'max_turfs' => -1,
            'max_grounds' => -1,
            'max_staff' => -1,
            'max_services' => -1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.plans.index'));

        $this->assertSame(1200.0, (float) $plan->fresh()->monthly_price);
    }

    public function test_admin_can_assign_subscription_and_record_manual_invoice(): void
    {
        $owner = Owner::firstOrFail();
        $proPlan = Plan::where('slug', 'pro-scale')->firstOrFail();

        $res = $this->actingAs($this->admin)->post(route('admin.subscriptions.store'), [
            'owner_id' => $owner->id,
            'plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'record_payment' => '1',
            'notes' => 'Upgraded by admin to Pro Scale ₹1,999',
        ]);

        $res->assertRedirect(route('admin.subscriptions.index'));
        $this->assertDatabaseHas('subscriptions', ['owner_id' => $owner->id, 'plan_id' => $proPlan->id, 'status' => 'active']);
        $this->assertDatabaseHas('subscription_payments', ['owner_id' => $owner->id, 'plan_id' => $proPlan->id, 'total_amount' => 1999.00, 'payment_type' => 'manual']);

        // Verify plan helper reflects upgraded Pro Scale plan
        $this->assertTrue(plan_allows('analytics_enabled', $owner->fresh()));
        $this->assertTrue(plan_allows('leads_enabled', $owner->fresh()));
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
            'customer_registration_fee' => 0,
            'owner_registration_fee' => 200,
            'services_module_price' => 100,
            'analytics_leads_module_price' => 300,
        ])->assertSessionHas('success');

        $this->assertSame('200', (string) setting('owner_registration_fee'));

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

        $this->actingAs($ownerUser)->get(route('admin.plans.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.settings.index'))->assertStatus(403);
    }
}
