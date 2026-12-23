<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\CommunicationLog;
use App\Models\Lead;
use App\Models\StaffAttendance;
use App\Traits\HandlesOwnerContext;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner();
        $plan = owner_active_plan($owner);

        $turfs = $owner->turfs()->withCount(['grounds', 'services'])->get();
        $services = $owner->services()->with('turf')->get();
        $leads = $owner->leads()->get();
        $coupons = $owner->coupons()->get();

        $totalLeads = $leads->count();
        $convertedLeads = $leads->where('stage', 'converted')->count();
        $conversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0;

        $stageBreakdown = [];
        foreach (Lead::STAGES as $stage) {
            $stageLeads = $leads->where('stage', $stage);
            $stageBreakdown[$stage] = [
                'count' => $stageLeads->count(),
                'value' => (float) $stageLeads->sum('estimated_value'),
                'percent' => $totalLeads > 0 ? (int) round(($stageLeads->count() / $totalLeads) * 100) : 0,
            ];
        }

        $sourceBreakdown = $leads->groupBy('source')->map(fn ($group, $source) => [
            'source' => $source,
            'count' => $group->count(),
            'value' => (float) $group->sum('estimated_value'),
        ])->values();

        $attendanceTotal = StaffAttendance::where('owner_id', $owner->id)->count();
        $attendancePresent = StaffAttendance::where('owner_id', $owner->id)->where('status', 'present')->count();
        $activeBookings = $owner->bookings()->whereNotIn('status', ['cancelled', 'expired', 'held'])->get();

        $summary = [
            'turfs_count' => $turfs->count(),
            'grounds_count' => $owner->grounds()->count(),
            'avg_base_rate' => $turfs->count() ? round((float) $turfs->avg('base_rate_30min'), 0) : 0,
            'avg_peak_rate' => $turfs->count() ? round((float) $turfs->avg('peak_rate_30min'), 0) : 0,
            'published_services' => $services->where('status', 'published')->count(),
            'avg_service_price' => $services->count() ? round((float) $services->avg('price'), 0) : 0,
            'total_leads' => $totalLeads,
            'conversion_rate' => $conversionRate,
            'pipeline_value' => (float) $leads->sum('estimated_value'),
            'converted_value' => (float) $leads->where('stage', 'converted')->sum('estimated_value'),
            'active_coupons' => $coupons->filter(fn ($c) => $c->computedStatus() === 'active')->count(),
            'coupon_redemptions' => (int) $coupons->sum('used_count'),
            'staff_attendance_rate' => $attendanceTotal > 0 ? round(($attendancePresent / $attendanceTotal) * 100, 1) : 100.0,
            'messages_sent' => CommunicationLog::where('owner_id', $owner->id)->where('channel', 'email')->count(),
            'enquiries_count' => $owner->inquiries()->count(),
            'total_bookings' => $activeBookings->count(),
            'booking_revenue' => (float) $activeBookings->sum('paid_amount'),
            'booking_hours' => round(((int) $activeBookings->sum('duration_minutes')) / 60, 1),
        ];

        return view('owner.analytics.index', compact(
            'owner',
            'plan',
            'turfs',
            'services',
            'stageBreakdown',
            'sourceBreakdown',
            'summary'
        ));
    }

    public function exportCsv(): StreamedResponse
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()->withCount(['grounds', 'services'])->get();
        $leads = $owner->leads()->with('turf')->get();

        $filename = 'owner-analytics-' . $owner->slug . '-' . now()->format('Ymd') . '.csv';

        activity_log('analytics.exported', 'Exported Owner Analytics & Lead Pipeline CSV', null, $owner->id);

        return response()->streamDownload(function () use ($owner, $turfs, $leads): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['SaimanTech TurfSaaS - Owner Analytics Export', $owner->business_name, now()->toDateTimeString()]);
            fputcsv($handle, []);
            fputcsv($handle, ['TURF INVENTORY SUMMARY']);
            fputcsv($handle, ['Turf Name', 'City', 'Status', 'Grounds', 'Services', 'Base 30-Min (INR)', 'Peak 30-Min (INR)']);
            foreach ($turfs as $turf) {
                fputcsv($handle, [
                    $turf->name,
                    $turf->city,
                    ucfirst($turf->status),
                    $turf->grounds_count,
                    $turf->services_count,
                    $turf->base_rate_30min,
                    $turf->peak_rate_30min,
                ]);
            }

            if (! feature_enabled('leads')) {
                fclose($handle);

                return;
            }

            fputcsv($handle, []);
            fputcsv($handle, ['LEADS PIPELINE SUMMARY']);
            fputcsv($handle, ['Lead Name', 'Phone', 'Sport Interest', 'Source', 'Stage', 'Estimated Value (INR)', 'Turf']);
            foreach ($leads as $lead) {
                fputcsv($handle, [
                    $lead->name,
                    $lead->phone,
                    $lead->sport_interest,
                    $lead->source,
                    ucfirst($lead->stage),
                    $lead->estimated_value,
                    $lead->turf?->name ?? 'General',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
