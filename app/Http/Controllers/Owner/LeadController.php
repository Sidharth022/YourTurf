<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveLeadRequest;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LeadController extends Controller implements HasMiddleware
{
    use HandlesOwnerContext;

    /**
     * Hidden at launch: switch on with FEATURE_LEADS=true (config/features.php).
     */
    public static function middleware(): array
    {
        return [new Middleware("feature:leads")];
    }

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $turfs = $owner->turfs()->orderBy('name')->get();

        $query = $owner->leads()->with(['turf', 'leadNotes.user'])->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('sport_interest', 'like', "%{$search}%");
            });
        }

        if ($request->filled('turf_id') && $request->turf_id !== 'all') {
            $query->where('turf_id', $request->turf_id);
        }

        $leads = $query->get();
        $leadsByStage = [];
        foreach (Lead::STAGES as $stage) {
            $leadsByStage[$stage] = $leads->where('stage', $stage)->values();
        }

        $pipelineSummary = [
            'total' => $leads->count(),
            'open_value' => (float) $leads->whereIn('stage', ['new', 'contacted', 'interested'])->sum('estimated_value'),
            'converted_count' => $leads->where('stage', 'converted')->count(),
            'converted_value' => (float) $leads->where('stage', 'converted')->sum('estimated_value'),
        ];

        return view('owner.leads.index', compact('owner', 'turfs', 'leads', 'leadsByStage', 'pipelineSummary'));
    }

    public function store(SaveLeadRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $lead = Lead::create([
            'owner_id' => $owner->id,
            'turf_id' => $validated['turf_id'] ?? null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'sport_interest' => $validated['sport_interest'],
            'source' => $validated['source'],
            'stage' => $validated['stage'] ?? 'new',
            'estimated_value' => $validated['estimated_value'] ?? 0,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if (! empty($validated['notes'])) {
            LeadNote::create([
                'owner_id' => $owner->id,
                'lead_id' => $lead->id,
                'user_id' => Auth::id(),
                'note' => $validated['notes'],
            ]);
        }

        activity_log('lead.created', "Added lead {$lead->name} ({$lead->stage})", $lead);

        return redirect()->route('owner.leads.index')->with('success', "Lead '{$lead->name}' added to pipeline.");
    }

    public function update(SaveLeadRequest $request, Lead $lead): RedirectResponse
    {
        $this->authorizeOwnerRecord($lead);
        $validated = $request->validated();

        $lead->update([
            'turf_id' => $validated['turf_id'] ?? null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'sport_interest' => $validated['sport_interest'],
            'source' => $validated['source'],
            'stage' => $validated['stage'] ?? $lead->stage,
            'estimated_value' => $validated['estimated_value'] ?? 0,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        activity_log('lead.updated', "Updated lead {$lead->name}", $lead);

        return redirect()->route('owner.leads.index')->with('success', "Lead '{$lead->name}' updated.");
    }

    public function updateStage(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeOwnerRecord($lead);

        $validated = $request->validate([
            'stage' => ['required', 'in:new,contacted,interested,converted,lost'],
        ]);

        $lead->update(['stage' => $validated['stage']]);

        LeadNote::create([
            'owner_id' => $lead->owner_id,
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'note' => 'Moved pipeline stage to ' . ucfirst($validated['stage']),
        ]);

        activity_log('lead.stage_changed', "Moved lead {$lead->name} to {$validated['stage']}", $lead);

        return back()->with('success', "Lead moved to " . ucfirst($validated['stage']) . '.');
    }

    public function addNote(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeOwnerRecord($lead);

        $validated = $request->validate([
            'note' => ['required', 'string', 'max:1000'],
        ]);

        LeadNote::create([
            'owner_id' => $lead->owner_id,
            'lead_id' => $lead->id,
            'user_id' => Auth::id(),
            'note' => $validated['note'],
        ]);

        $lead->update(['notes' => $validated['note']]);
        activity_log('lead.note_added', "Added follow-up note for {$lead->name}", $lead);

        return back()->with('success', 'Follow-up note added.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $this->authorizeOwnerRecord($lead);
        $name = $lead->name;
        $lead->delete();

        activity_log('lead.deleted', "Removed lead {$name}", $lead);

        return redirect()->route('owner.leads.index')->with('success', "Lead '{$name}' deleted.");
    }
}
