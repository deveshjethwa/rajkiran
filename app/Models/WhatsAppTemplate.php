<?php

namespace App\Models;

use App\Enums\NotificationEvent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('whatsapp_templates')]
#[Fillable(['event', 'body', 'provider_template', 'language', 'is_active'])]
class WhatsAppTemplate extends Model
{
    protected function casts(): array
    {
        return ['event' => NotificationEvent::class, 'is_active' => 'boolean'];
    }
}
