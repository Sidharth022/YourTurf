<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\Lead;
use App\Traits\HandlesOwnerContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner()->load('user');
        $subscription = $owner->activeSubscription();
        $plan = $subscription?->plan;

        $usage = [
            'turfs' => $owner->turfs()->count(),
            'grounds' => $owner->grounds()->count(),
            'services' => $owner->services()->count(),
            'staff' => $owner->staffMembers()->count(),
        ];

        $quotas = [];
        foreach (['turfs' => 'Turfs Registered', 'grounds' => 'Grounds / Courts', 'services' => 'Active Services', 'staff' => 'Staff Accounts'] as $key => $label) {
            $limit = $plan ? (int) $plan->{'max_' . $key} : 0;
            $used = $usage[$key];
            $isUnlimited = $limit < 0;
            $pct = $isUnlimited ? min(100, $used * 10) : ($limit > 0 ? (int) min(100, round(($used / $limit) * 100)) : 0);

            $quotas[$key] = [
                'label' => $label,
                'used' => $used,
                'limit' => $limit,
                'limit_label' => $isUnlimited ? 'Unlimited' : (string) $limit,
                'percent' => $pct,
                'unlimited' => $isUnlimited,
            ];
        }

        $stats = [
            'approved_turfs' => $owner->turfs()->where('status', 'approved')->count(),
            'pending_turfs' => $owner->turfs()->where('status', 'pending')->count(),
            'draft_turfs' => $owner->turfs()->where('status', 'draft')->count(),
            'active_grounds' => $owner->grounds()->where('is_active', true)->count(),
            'published_services' => $owner->services()->where('status', 'published')->count(),
            'active_staff' => $owner->staffMembers()->where('is_active', true)->count(),
            'open_leads' => $owner->leads()->whereIn('stage', ['new', 'contacted', 'interested'])->count(),
            'pipeline_value' => (float) $owner->leads()->whereIn('stage', ['new', 'contacted', 'interested'])->sum('estimated_value'),
            'active_coupons' => $owner->coupons()->where('is_active', true)->count(),
            'new_submissions' => $owner->formSubmissions()->where('status', 'new')->count(),
            'today_bookings' => $owner->bookings()->whereDate('booking_date', today())->whereIn('status', ['pending', 'confirmed', 'completed'])->count(),
            'booking_revenue' => (float) $owner->bookings()->whereNotIn('status', ['cancelled', 'expired', 'held'])->sum('paid_amount'),
        ];

        $recentTurfs = $owner->turfs()->withCount(['grounds', 'services'])->latest('id')->take(5)->get();
        $recentBookings = $owner->bookings()
            ->with(['turf:id,name', 'ground:id,name'])
            ->whereNotIn('status', ['expired'])
            ->latest('starts_at')
            ->take(5)
            ->get();
        $recentSubmissions = FormSubmission::where('owner_id', $owner->id)
            ->with(['customForm', 'turf'])
            ->latest('id')
            ->take(5)
            ->get();
        $recentLeads = Lead::where('owner_id', $owner->id)
            ->with('turf')
            ->latest('id')
            ->take(5)
            ->get();

        return view('owner.dashboard', compact(
            'owner',
            'subscription',
            'plan',
            'quotas',
            'stats',
            'recentTurfs',
            'recentBookings',
            'recentSubmissions',
            'recentLeads'
        ));
    }
}
