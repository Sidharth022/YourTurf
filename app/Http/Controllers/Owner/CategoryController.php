<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveCategoryRequest;
use App\Models\TurfCategory;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use HandlesOwnerContext;

    public function index(): View
    {
        $owner = $this->owner();
        TurfCategory::ensureDefaultsForOwner($owner);

        $categories = $owner->categories()
            ->withCount('turfs')
            ->orderBy('name')
            ->get();

        return view('owner.categories.index', compact('owner', 'categories'));
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $baseSlug = Str::slug($validated['name']) ?: 'sport';
        $slug = $baseSlug;
        $counter = 1;
        while ($owner->categories()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $category = TurfCategory::create([
            'owner_id' => $owner->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'icon' => $validated['icon'] ?: 'bi-trophy',
            'default_max_players' => (int) $validated['default_max_players'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        activity_log('turf_category.created', "Created turf category {$category->name}", $category);

        return back()->with('success', "Category '{$category->name}' added.");
    }

    public function update(SaveCategoryRequest $request, TurfCategory $category): RedirectResponse
    {
        $this->authorizeOwnerRecord($category);
        $validated = $request->validated();

        $category->update([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: $category->icon,
            'default_max_players' => (int) $validated['default_max_players'],
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        activity_log('turf_category.updated', "Updated category {$category->name}", $category);

        return back()->with('success', "Category '{$category->name}' updated.");
    }

    public function destroy(TurfCategory $category): RedirectResponse
    {
        $this->authorizeOwnerRecord($category);
        $name = $category->name;
        $category->turfs()->detach();
        $category->delete();

        activity_log('turf_category.deleted', "Removed category {$name}", $category);

        return back()->with('success', "Category '{$name}' deleted.");
    }
}
