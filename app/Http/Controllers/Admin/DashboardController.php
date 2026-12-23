<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Owner;
use App\Models\OwnerWalletTransaction;
use App\Models\OwnerWithdrawal;
use App\Models\Turf;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_owners' => Owner::count(),
            'active_owners' => Owner::where('status', 'active')->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'approved_turfs' => Turf::where('status', 'approved')->count(),
            'pending_turfs' => Turf::where('status', 'pending')->count(),
            'total_bookings' => Booking::whereNotIn('status', ['expired', 'held'])->count(),
            'booking_gmv' => (float) Booking::whereNotIn('status', ['cancelled', 'expired', 'held'])->sum('paid_amount'),
            'commission_earned' => (float) OwnerWalletTransaction::where('type', 'credit_booking')->sum('commission_amount'),
            'convenience_fees' => (float) Booking::whereIn('payment_status', ['paid', 'partially_paid'])->sum('convenience_fee'),
            'pending_payouts_count' => OwnerWithdrawal::where('status', 'pending')->count(),
            'pending_payouts_amount' => (float) OwnerWithdrawal::where('status', 'pending')->sum('amount'),
            'commission_percent' => (float) setting('platform_commission_percent', 4),
            'convenience_percent' => (float) setting('convenience_fee_percent', 2.5),
            'min_convenience_fee' => (float) setting('min_convenience_fee', 25),
            'min_on_arrival_percent' => (int) setting('min_on_arrival_percent', 20),
            'owner_signup_fee' => (float) setting('owner_signup_verification_fee', 49),
        ];

        $recentBookings = Booking::with(['turf:id,name', 'owner:id,business_name'])
            ->whereNotIn('status', ['expired', 'held'])
            ->latest('id')
            ->limit(6)
            ->get();

        $recentLogs = ActivityLog::with('user')->latest('id')->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentBookings', 'recentLogs'));
    }
}
