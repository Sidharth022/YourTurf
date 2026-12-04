<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateCustomerProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();
        $stats = [
            'favourites_count' => $user->favouriteTurfs()->count(),
            'reviews_count' => $user->reviews()->count(),
            'tickets_count' => $user->supportTickets()->count(),
        ];

        return view('customer.profile.edit', compact('user', 'stats'));
    }

    public function update(UpdateCustomerProfileRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'preferred_city' => $validated['preferred_city'] ?? null,
            'preferred_sport' => $validated['preferred_sport'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('customers/avatars', 'public');
        }

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        activity_log('customer.profile_updated', 'Updated player profile settings', $user);

        return redirect()->route('customer.profile.edit')->with('success', 'Player profile updated successfully.');
    }
}
