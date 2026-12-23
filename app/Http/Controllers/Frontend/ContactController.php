<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\NewContactMessageNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * General enquiries from the main website. These are not tied to a venue,
 * so they go to the platform admins rather than to a turf owner.
 */
class ContactController extends Controller
{
    public function store(StoreContactMessageRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $contactMessage = ContactMessage::create([
            'user_id' => $request->user()?->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'topic' => $validated['topic'],
            'message' => $validated['message'],
            'status' => 'new',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        activity_log(
            'website.contact.submitted',
            "Website enquiry ({$contactMessage->topicLabel()}) from {$contactMessage->name}",
            $contactMessage
        );

        try {
            $admins = User::query()->where('role', 'admin')->where('is_active', true)->get();
            Notification::send($admins, new NewContactMessageNotification($contactMessage));
        } catch (Throwable $e) {
            report($e);
        }

        $successMessage = 'Thanks, '.Str::before($contactMessage->name, ' ').'! Your message has reached the YourTurf team. We usually reply within one working day.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'title' => 'Message sent',
                'message' => $successMessage,
            ], 201);
        }

        return redirect()
            ->to(route('home').'#contact')
            ->with('success', $successMessage);
    }
}
