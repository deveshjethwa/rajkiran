<?php

namespace Database\Seeders;

use App\Enums\NotificationEvent;
use App\Models\WhatsAppTemplate;
use Illuminate\Database\Seeder;

class WhatsAppTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (NotificationEvent::cases() as $event) {
            WhatsAppTemplate::query()->firstOrCreate(['event' => $event->value], [
                'body' => $event->defaultBody(),
                'language' => 'en',
                'is_active' => true,
            ]);
        }
    }
}
