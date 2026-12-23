<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateBusinessProfileRequest;
use App\Services\OwnerVerificationService;
use App\Traits\HandlesOwnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function update(UpdateBusinessProfileRequest $request, OwnerVerificationService $verificationService): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validated();

        $oldPhone = $verificationService->normalizePhone($owner->phone);
        $newPhone = $verificationService->normalizePhone($validated['phone']);

        if ($newPhone !== $oldPhone) {
            $verificationService->assertPhoneAvailableForFreeOwner($newPhone, $owner->id);
        }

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

        if ($newPhone !== $oldPhone) {
            $data['phone_verified_at'] = null;
            $data['phone_otp_code'] = null;
        }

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

    public function sendPhoneOtp(Request $request, OwnerVerificationService $verificationService): RedirectResponse
    {
        $owner = $this->owner()->load('user');
        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:20'],
        ]);

        $issued = $verificationService->sendPhoneOtp($owner, $validated['phone']);

        $previewMsg = ! empty($issued['otp'])
            ? "Mobile OTP issued for {$issued['phone']}: {$issued['otp']} (Test/Local preview)."
            : "A 6-digit verification code has been dispatched to {$issued['phone']}.";

        return redirect()->route('owner.profile.edit')->with('info', $previewMsg);
    }

    public function verifyPhoneOtp(Request $request, OwnerVerificationService $verificationService): RedirectResponse
    {
        $owner = $this->owner();
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        if (! $verificationService->verifyPhoneOtp($owner, $validated['otp'])) {
            return back()->withErrors(['otp' => 'Invalid or expired 6-digit mobile verification code.']);
        }

        return redirect()->route('owner.profile.edit')
            ->with('success', 'Mobile number verified! Eligible turfs submitted on your account now publish automatically.');
    }
}
