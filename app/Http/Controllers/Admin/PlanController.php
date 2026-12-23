<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Models\Plan;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withCount(['subscriptions' => fn ($q) => $q->whereIn('status', ['active', 'trialing'])])
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();

        $modulePricing = [
            'customer_fee' => (float) setting('customer_registration_fee', 0),
            'owner_base' => (float) setting('owner_registration_fee', 200),
            'services_addon' => (float) setting('services_module_price', 100),
            'analytics_leads_addon' => (float) setting('analytics_leads_module_price', 300),
        ];

        return view('admin.plans.index', compact('plans', 'modulePricing'));
    }

    public function create(): View
    {
        return view('admin.plans.create');
    }

    public function store(StorePlanRequest $request, PaymentService $paymentService): RedirectResponse
    {
        $data = $this->extractPlanAttributes($request, $request->validated());
        $data['slug'] = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);
        $data['sort_order'] = (Plan::max('sort_order') ?? 0) + 1;

        $plan = Plan::create($data);

        if ($request->boolean('sync_razorpay', true) && $paymentService->isLiveCheckoutConfigured()) {
            try {
                $paymentService->syncPlanToRazorpay($plan);
            } catch (\Throwable $e) {
                // Keep plan creation resilient even if Razorpay sync is done manually later
            }
        }

        activity_log('admin.plan.created', "Created SaaS plan {$plan->name} (₹{$plan->monthly_price}/mo)", $plan);

        return redirect()->route('admin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" created successfully.");
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.edit', compact('plan'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan, PaymentService $paymentService): RedirectResponse
    {
        $data = $this->extractPlanAttributes($request, $request->validated());
        $data['slug'] = Str::slug($data['slug']);

        $monthlyChanged = round((float) $plan->monthly_price, 2) !== round((float) $data['monthly_price'], 2);
        $yearlyChanged = round((float) $plan->yearly_price, 2) !== round((float) $data['yearly_price'], 2);

        if ($monthlyChanged) {
            $data['razorpay_monthly_plan_id'] = null;
        }
        if ($yearlyChanged) {
            $data['razorpay_yearly_plan_id'] = null;
        }
        if ($monthlyChanged || $yearlyChanged) {
            $data['razorpay_synced_at'] = null;
        }

        $plan->update($data);

        if (($monthlyChanged || $yearlyChanged) && $paymentService->isLiveCheckoutConfigured()) {
            try {
                $paymentService->syncPlanToRazorpay($plan->fresh());
            } catch (\Throwable $e) {
                // Keep plan update resilient if offline; admin can trigger Sync Razorpay anytime
            }
        }

        activity_log('admin.plan.updated', "Updated SaaS plan {$plan->name} (₹{$plan->monthly_price}/mo)", $plan);

        return redirect()->route('admin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" updated successfully.");
    }

    public function syncRazorpay(Plan $plan, PaymentService $paymentService): RedirectResponse
    {
        $synced = $paymentService->syncPlanToRazorpay($plan, true);

        activity_log('admin.plan.synced_razorpay', "Synced {$plan->name} plans to Razorpay ({$synced['monthly_plan_id']} / {$synced['yearly_plan_id']})", $plan);

        return back()->with('success', "Synced \"{$plan->name}\" to Razorpay! Monthly: {$synced['monthly_plan_id']}, Yearly: {$synced['yearly_plan_id']}");
    }

    public function toggleActive(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        $status = $plan->is_active ? 'enabled' : 'disabled';
        activity_log('admin.plan.toggled', "Plan {$plan->name} {$status}", $plan);

        return back()->with('success', "Plan \"{$plan->name}\" has been {$status}.");
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->whereIn('status', ['active', 'trialing'])->exists()) {
            return back()->with('error', 'Cannot archive a plan that currently has active owner subscriptions.');
        }

        $name = $plan->name;
        $plan->delete();

        activity_log('admin.plan.deleted', "Archived SaaS plan {$name}", $plan);

        return redirect()->route('admin.plans.index')
            ->with('success', "Plan \"{$name}\" archived.");
    }

    /**
     * Map validated fields + boolean feature toggles + newline highlights cleanly.
     */
    private function extractPlanAttributes(Request $request, array $validated): array
    {
        $highlights = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['highlights_text'] ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        return [
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? '',
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'base_registration_price' => $validated['base_registration_price'],
            'services_addon_price' => $validated['services_addon_price'],
            'analytics_leads_addon_price' => $validated['analytics_leads_addon_price'],
            'monthly_price' => $validated['monthly_price'],
            'yearly_price' => $validated['yearly_price'],
            'is_free' => $request->boolean('is_free') || (float) $validated['monthly_price'] <= 0,
            'verification_fee' => (float) ($validated['verification_fee'] ?? 0),
            'commission_percent' => (float) ($validated['commission_percent'] ?? 0),
            'convenience_fee_percent' => (float) ($validated['convenience_fee_percent'] ?? 0),
            'min_convenience_fee' => (float) ($validated['min_convenience_fee'] ?? 0),
            'min_on_arrival_percent' => (int) ($validated['min_on_arrival_percent'] ?? 0),
            'auto_approve_turfs' => $request->boolean('auto_approve_turfs', true),
            'trial_days' => $validated['trial_days'],
            'max_turfs' => $validated['max_turfs'],
            'max_grounds' => $validated['max_grounds'],
            'max_staff' => $validated['max_staff'],
            'max_services' => $validated['max_services'],
            'services_enabled' => $request->boolean('services_enabled'),
            'analytics_enabled' => $request->boolean('analytics_enabled'),
            'leads_enabled' => $request->boolean('leads_enabled'),
            'custom_forms_enabled' => $request->boolean('custom_forms_enabled'),
            'coupons_enabled' => $request->boolean('coupons_enabled'),
            'whatsapp_enabled' => $request->boolean('whatsapp_enabled'),
            'advanced_reports_enabled' => $request->boolean('advanced_reports_enabled'),
            'highlights' => $highlights,
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
