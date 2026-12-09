<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveServiceRequest;
use App\Models\Service;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    use HandlesOwnerContext;

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $plan = owner_active_plan($owner);
        $turfs = $owner->turfs()->orderBy('name')->get();

        $query = $owner->services()->with('turf')->latest('id');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('turf_id') && $request->turf_id !== 'all') {
            $query->where('turf_id', $request->turf_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $services = $query->paginate(12)->withQueryString();
        $serviceCount = $owner->services()->count();
        $serviceQuotaReached = plan_limit_reached('services', $serviceCount, $owner);

        return view('owner.services.index', compact(
            'owner',
            'plan',
            'turfs',
            'services',
            'serviceCount',
            'serviceQuotaReached'
        ));
    }

    public function store(SaveServiceRequest $request): RedirectResponse
    {
        $owner = $this->owner();

        if (plan_limit_reached('services', $owner->services()->count(), $owner)) {
            return redirect()->route('owner.subscription.index')
                ->with('warning', 'Service limit reached on your current plan. Upgrade to Pro Scale for unlimited services.');
        }

        $validated = $request->validated();
        $slug = $this->generateUniqueSlug(
            Service::class,
            ($validated['slug'] ?? null) ?: $validated['title'],
            $owner->id,
            null,
            true
        );

        $service = Service::create([
            'owner_id' => $owner->id,
            'turf_id' => $validated['turf_id'],
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'price' => $validated['price'],
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ]);

        activity_log('service.created', "Created service {$service->title}", $service);

        return redirect()->route('owner.services.index')->with('success', "Service '{$service->title}' created.");
    }

    public function update(SaveServiceRequest $request, Service $service): RedirectResponse
    {
        $this->authorizeOwnerRecord($service);
        $owner = $this->owner();
        $validated = $request->validated();

        $slug = $this->generateUniqueSlug(
            Service::class,
            ($validated['slug'] ?? null) ?: $validated['title'],
            $owner->id,
            $service->id,
            true
        );

        $service->update([
            'turf_id' => $validated['turf_id'],
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
            'duration_minutes' => $validated['duration_minutes'],
            'price' => $validated['price'],
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ]);

        activity_log('service.updated', "Updated service {$service->title}", $service);

        return redirect()->route('owner.services.index')->with('success', "Service '{$service->title}' updated.");
    }

    public function toggleStatus(Service $service): RedirectResponse
    {
        $this->authorizeOwnerRecord($service);
        $newStatus = $service->status === 'published' ? 'draft' : 'published';
        $service->update(['status' => $newStatus]);

        activity_log('service.toggled', "Marked service {$service->title} as {$newStatus}", $service);

        return back()->with('success', "Service marked as " . ucfirst($newStatus) . '.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->authorizeOwnerRecord($service);
        $title = $service->title;
        $service->delete();

        activity_log('service.deleted', "Deleted service {$title}", $service);

        return redirect()->route('owner.services.index')->with('success', "Service '{$title}' deleted.");
    }
}
