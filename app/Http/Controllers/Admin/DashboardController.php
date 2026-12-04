<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Owner;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_owners' => Owner::count(),
            'pending_owners' => Owner::where('status', 'pending')->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'total_plans' => Plan::where('is_active', true)->count(),
            'active_subscriptions' => Subscription::whereIn('status', ['active', 'trialing'])->count(),
            'total_revenue' => (float) SubscriptionPayment::where('status', 'paid')->sum('total_amount'),
            'monthly_revenue' => (float) SubscriptionPayment::where('status', 'paid')
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('total_amount'),
        ];

        $plans = Plan::withCount(['subscriptions' => fn ($q) => $q->whereIn('status', ['active', 'trialing'])])
            ->orderBy('sort_order')
            ->get();

        $recentPayments = SubscriptionPayment::with(['owner', 'plan'])
            ->latest('id')
            ->limit(6)
            ->get();

        $recentLogs = ActivityLog::with('user')->latest('id')->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'plans', 'recentPayments', 'recentLogs'));
    }
}
