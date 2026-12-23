<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Sent to every active platform admin when someone submits the general
 * contact form on the main website.
 */
class NewContactMessageNotification extends Notification
{
    public function __construct(public ContactMessage $contactMessage)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'contact_message',
            'icon' => 'bi-chat-left-text',
            'title' => 'Website enquiry: '.$this->contactMessage->topicLabel(),
            'body' => $this->contactMessage->name.': '.Str::limit($this->contactMessage->message, 110),
            'url' => route('admin.contact-messages.show', $this->contactMessage),
            'contact_message_id' => $this->contactMessage->id,
        ];
    }
}
