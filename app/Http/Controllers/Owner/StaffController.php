<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveStaffRequest;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller implements HasMiddleware
{
    use HandlesOwnerContext;

    /**
     * Hidden at launch: switch on with FEATURE_STAFF=true (config/features.php).
     */
    public static function middleware(): array
    {
        return [new Middleware("feature:staff")];
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $plan = owner_active_plan($owner);
        $turfs = $owner->turfs()->orderBy('name')->get();

        $query = $owner->staffMembers()->with('turf')->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('role_title', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $staff = $query->paginate(12)->withQueryString();
        $staffCount = $owner->staffMembers()->count();
        $staffQuotaReached = false;

        $recentAttendances = StaffAttendance::where('owner_id', $owner->id)
            ->with('staffMember')
            ->latest('attendance_date')
            ->latest('id')
            ->take(20)
            ->get()
            ->groupBy(fn (StaffAttendance $row) => $row->attendance_date->format('Y-m-d'));

        return view('owner.staff.index', compact(
            'owner',
            'plan',
            'turfs',
            'staff',
            'staffCount',
            'staffQuotaReached',
            'recentAttendances'
        ));
    }

    public function store(SaveStaffRequest $request): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validated();
        $turfIds = array_map('intval', $validated['turf_ids'] ?? []);
        $primaryTurfId = $validated['turf_id'] ?? ($turfIds[0] ?? null);

        $member = StaffMember::create([
            'owner_id' => $owner->id,
            'turf_id' => $primaryTurfId,
            'turf_ids' => $turfIds,
            'name' => $validated['name'],
            'role_title' => $validated['role_title'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'shift_label' => $validated['shift_label'],
            'shift_start' => $validated['shift_start'] ?? '06:00',
            'shift_end' => $validated['shift_end'] ?? '14:00',
            'working_days' => array_values($validated['working_days'] ?? ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        activity_log('staff.created', "Added staff member {$member->name}", $member);

        return redirect()->route('owner.staff.index')->with('success', "Staff member '{$member->name}' added.");
    }

    public function update(SaveStaffRequest $request, StaffMember $staffMember): RedirectResponse
    {
        $this->authorizeOwnerRecord($staffMember);
        $validated = $request->validated();
        $turfIds = array_map('intval', $validated['turf_ids'] ?? []);

        $staffMember->update([
            'turf_id' => $validated['turf_id'] ?? ($turfIds[0] ?? null),
            'turf_ids' => $turfIds,
            'name' => $validated['name'],
            'role_title' => $validated['role_title'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
            'shift_label' => $validated['shift_label'],
            'shift_start' => $validated['shift_start'] ?? '06:00',
            'shift_end' => $validated['shift_end'] ?? '14:00',
            'working_days' => array_values($validated['working_days'] ?? []),
            'is_active' => $request->boolean('is_active'),
        ]);

        activity_log('staff.updated', "Updated staff member {$staffMember->name}", $staffMember);

        return redirect()->route('owner.staff.index')->with('success', "Staff member '{$staffMember->name}' updated.");
    }

    public function toggleStatus(StaffMember $staffMember): RedirectResponse
    {
        $this->authorizeOwnerRecord($staffMember);
        $staffMember->update(['is_active' => ! $staffMember->is_active]);

        return back()->with('success', 'Staff status updated.');
    }

    public function destroy(StaffMember $staffMember): RedirectResponse
    {
        $this->authorizeOwnerRecord($staffMember);
        $name = $staffMember->name;
        $staffMember->delete();

        activity_log('staff.deleted', "Removed staff member {$name}", $staffMember);

        return redirect()->route('owner.staff.index')->with('success', "Staff member '{$name}' removed.");
    }

    public function markAttendance(Request $request): RedirectResponse
    {
        $owner = $this->owner();

        $validated = $request->validate([
            'attendance_date' => ['required', 'date'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', 'in:present,absent,leave,off_day'],
            'records.*.check_in_time' => ['nullable', 'string', 'max:10'],
        ]);

        foreach ($validated['records'] as $staffId => $record) {
            $member = $owner->staffMembers()->find((int) $staffId);
            if (! $member) {
                continue;
            }

            StaffAttendance::updateOrCreate(
                [
                    'staff_member_id' => $member->id,
                    'attendance_date' => $validated['attendance_date'],
                ],
                [
                    'owner_id' => $owner->id,
                    'status' => $record['status'],
                    'check_in_time' => $record['check_in_time'] ?? null,
                ]
            );
        }

        activity_log('staff.attendance_marked', 'Updated staff attendance for ' . $validated['attendance_date']);

        return back()->with('success', 'Attendance log saved for ' . $validated['attendance_date'] . '.');
    }
}
