<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateBusinessProfileRequest;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BusinessProfileController extends Controller
{
    use HandlesOwnerContext;

    public function edit(): View
    {
        $owner = $this->owner()->load('user');
        $plan = owner_active_plan($owner);

        return view('owner.profile.edit', compact('owner', 'plan'));
    }

    public function update(UpdateBusinessProfileRequest $request): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $data = [
            'business_name' => $validated['business_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'address' => $validated['address'] ?? null,
            'gst_number' => $validated['gst_number'] ?? null,
            'website' => $validated['website'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        if ($request->hasFile('logo')) {
            if ($owner->logo) {
                Storage::disk('public')->delete($owner->logo);
            }
            $data['logo'] = $request->file('logo')->store('owners/logos', 'public');
        }

        $owner->update($data);
        activity_log('owner.profile_updated', 'Updated business profile for ' . $owner->business_name, $owner);

        return redirect()->route('owner.profile.edit')->with('success', 'Business profile updated successfully.');
    }
}
