<?php

namespace App\Enums;

enum WhatsAppStatus: string
{
    case Queued = 'queued';
    case Accepted = 'accepted';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
    case ClickToChat = 'click_to_chat';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Queued',
            self::Accepted => 'Accepted by WhatsApp (awaiting confirmation)',
            self::Sent => 'Sent',
            self::Delivered => 'Delivered',
            self::Read => 'Read',
            self::Failed => 'Failed',
            self::ClickToChat => 'Manual (click-to-chat)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Queued, self::Accepted => 'amber',
            self::Sent => 'sky',
            self::Delivered, self::Read => 'emerald',
            self::Failed => 'rose',
            self::ClickToChat => 'stone',
        };
    }
}
