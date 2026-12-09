<?php

namespace App\Support;

class WhatsAppLink
{
    /**
     * Normalise an Indian phone number to international digits (91XXXXXXXXXX).
     */
    public static function normalise(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = '91'.$digits;
        }

        return $digits;
    }

    public static function make(?string $phone, ?string $message = null): string
    {
        $url = 'https://wa.me/'.self::normalise($phone);

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }

    public static function shop(?string $message = null): string
    {
        return self::make(app(Settings::class)->whatsappNumber(), $message);
    }
}
