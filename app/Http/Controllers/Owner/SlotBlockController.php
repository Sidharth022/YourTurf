<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreSlotBlockRequest;
use App\Models\Ground;
use App\Models\TurfSlotBlock;
use App\Traits\HandlesOwnerContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SlotBlockController extends Controller
{
    use HandlesOwnerContext;

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()->with('grounds:id,turf_id,name')->orderBy('name')->get(['id', 'name']);

        $blocks = $owner->slotBlocks()
            ->with(['turf:id,name', 'ground:id,name'])
            ->when($request->filled('turf_id'), fn ($q) => $q->where('turf_id', $request->integer('turf_id')))
            ->latest('block_date')
            ->latest('starts_at')
            ->paginate(20)
            ->withQueryString();

        return view('owner.blocks.index', compact('owner', 'turfs', 'blocks'));
    }

    public function store(StoreSlotBlockRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $turf = $owner->turfs()->findOrFail((int) $validated['turf_id']);
        $groundId = ! empty($validated['ground_id']) ? (int) $validated['ground_id'] : null;

        if ($groundId) {
            Ground::where('owner_id', $owner->id)->where('turf_id', $turf->id)->findOrFail($groundId);
        }

        $date = Carbon::parse($validated['block_date'])->startOfDay();
        $isFullDay = $request->boolean('is_full_day');

        if ($isFullDay) {
            $startsAt = $date->copy();
            $endsAt = $date->copy()->addDay();
        } else {
            $startStr = $validated['start_time'] ?: '08:00';
            $endStr = $validated['end_time'] ?: '10:00';
            $startsAt = $date->copy()->setTimeFromTimeString($startStr);
            $endsAt = $endStr === '24:00'
                ? $date->copy()->addDay()->startOfDay()
                : $date->copy()->setTimeFromTimeString($endStr);

            if ($endsAt->lte($startsAt)) {
                $endsAt->addDay();
            }
        }

        $block = TurfSlotBlock::create([
            'owner_id' => $owner->id,
            'turf_id' => $turf->id,
            'ground_id' => $groundId,
            'block_date' => $date->toDateString(),
            'is_full_day' => $isFullDay,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'reason' => $validated['reason'] ?: 'Owner Maintenance / Private Event',
            'created_by' => auth()->id(),
        ]);

        activity_log('slot_block.created', "Blocked slots on {$turf->name} ({$date->toDateString()})", $block);

        return back()->with('success', 'Slot block created. Customer availability updated immediately.');
    }

    public function destroy(TurfSlotBlock $block): RedirectResponse
    {
        $this->authorizeOwnerRecord($block);
        $block->delete();

        activity_log('slot_block.deleted', 'Removed owner slot block', $block);

        return back()->with('success', 'Slot block removed and slots reopened.');
    }
}
