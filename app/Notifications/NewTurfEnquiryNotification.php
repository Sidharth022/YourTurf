<?php

namespace App\Notifications;

use App\Models\TurfInquiry;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Sent to the venue owner's user account when a visitor submits the
 * contact form on a turf microsite.
 */
class NewTurfEnquiryNotification extends Notification
{
    public function __construct(public TurfInquiry $inquiry)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $turfName = $this->inquiry->turf?->name ?? 'your venue';

        return [
            'kind' => 'turf_enquiry',
            'icon' => 'bi-envelope-paper',
            'title' => 'New enquiry for '.$turfName,
            'body' => $this->inquiry->name.': '.Str::limit($this->inquiry->message, 110),
            'url' => route('owner.enquiries.index', ['highlight' => $this->inquiry->id]),
            'inquiry_id' => $this->inquiry->id,
            'turf_id' => $this->inquiry->turf_id,
        ];
    }
}
