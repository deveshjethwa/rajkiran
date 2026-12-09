<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NewEnquiryReceived extends Notification
{
    public function __construct(public Enquiry $enquiry) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'message-square-heart',
            'title' => 'New '.($this->enquiry->type === 'design' ? 'design' : 'contact').' enquiry',
            'message' => $this->enquiry->name.': '.Str::limit($this->enquiry->message, 80),
            'url' => route('admin.enquiries.show', $this->enquiry),
        ];
    }
}
