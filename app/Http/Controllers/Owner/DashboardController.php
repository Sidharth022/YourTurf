<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\TurfInquiry;
use App\Traits\HandlesOwnerContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner()->load('user');
        $commissionRate = (float) setting('platform_commission_percent', 4);

        $usage = [
            'turfs' => $owner->turfs()->count(),
            'grounds' => $owner->grounds()->count(),
            'services' => $owner->services()->count(),
            'staff' => $owner->staffMembers()->count(),
        ];

        $stats = [
            'turfs_count' => $usage['turfs'],
            'grounds_count' => $usage['grounds'],
            'services_count' => $usage['services'],
            'staff_count' => $usage['staff'],
            'approved_turfs' => $owner->turfs()->where('status', 'approved')->count(),
            'pending_turfs' => $owner->turfs()->where('status', 'pending')->count(),
            'draft_turfs' => $owner->turfs()->where('status', 'draft')->count(),
            'active_grounds' => $owner->grounds()->where('is_active', true)->count(),
            'published_services' => $owner->services()->where('status', 'published')->count(),
            'active_staff' => $owner->staffMembers()->where('is_active', true)->count(),
            'open_leads' => $owner->leads()->whereIn('stage', ['new', 'contacted', 'interested'])->count(),
            'pipeline_value' => (float) $owner->leads()->whereIn('stage', ['new', 'contacted', 'interested'])->sum('estimated_value'),
            'active_coupons' => $owner->coupons()->where('is_active', true)->count(),
            'new_enquiries' => $owner->inquiries()->where('status', 'new')->count(),
            'today_bookings' => $owner->bookings()->whereDate('booking_date', today())->whereIn('status', ['pending', 'confirmed', 'completed'])->count(),
            'booking_revenue' => (float) $owner->bookings()->whereNotIn('status', ['cancelled', 'expired', 'held'])->sum('paid_amount'),
            'wallet_available' => $owner->availableBalance(),
            'wallet_pending' => $owner->pendingBalance(),
        ];

        $recentTurfs = $owner->turfs()->withCount(['grounds', 'services'])->latest('id')->take(5)->get();
        $recentBookings = $owner->bookings()
            ->with(['turf:id,name', 'ground:id,name'])
            ->whereNotIn('status', ['expired'])
            ->latest('starts_at')
            ->take(5)
            ->get();
        $recentInquiries = TurfInquiry::where('owner_id', $owner->id)
            ->with('turf:id,name')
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
            'commissionRate',
            'stats',
            'recentTurfs',
            'recentBookings',
            'recentInquiries',
            'recentLeads'
        ));
    }
}
