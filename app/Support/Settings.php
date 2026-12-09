<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Key/value application settings stored in the database and cached.
 * Values are JSON encoded so arrays (opening hours, homepage blocks) round-trip.
 */
class Settings
{
    public const CACHE_KEY = 'app.settings';

    /**
     * Keys whose values are encrypted at rest.
     *
     * @var list<string>
     */
    public const ENCRYPTED = ['whatsapp_access_token', 'whatsapp_app_secret'];

    /** @var array<string, mixed>|null */
    protected ?array $loaded = null;

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'shop_name' => 'RajKiran Tailors & Boutique',
            'shop_tagline' => 'Exclusive Ladies Tailoring & Designer Boutique',
            'shop_logo' => null,
            'shop_favicon' => null,
            'shop_phone' => '',
            'shop_alt_phone' => '',
            'shop_whatsapp' => '',
            'shop_email' => '',
            'shop_address' => '',
            'shop_city' => '',
            'shop_state' => 'Maharashtra',
            'shop_pincode' => '',
            'shop_map_link' => '',
            'shop_map_embed' => '',
            'shop_map_directions' => '',
            'shop_map_lat' => null,
            'shop_map_lng' => null,
            'opening_hours' => [
                ['day' => 'Monday - Saturday', 'hours' => '10:00 AM - 8:30 PM'],
                ['day' => 'Sunday', 'hours' => '11:00 AM - 5:00 PM'],
            ],
            'social_instagram' => '',
            'social_facebook' => '',
            'social_youtube' => '',
            'social_pinterest' => '',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'gst_enabled' => false,
            'gstin' => '',
            'gst_default_type' => 'intra_state',
            'gst_rate' => 5,
            'invoice_prefix' => 'RK-INV',
            'order_prefix' => 'RK-ORD',
            'receipt_prefix' => 'RK-RCP',
            'customer_prefix' => 'RKC',
            'invoice_terms' => "Goods once delivered will not be taken back.\nPlease collect your garments within 30 days of the delivery date.\nAlterations are free within 7 days of delivery.",
            'invoice_footer' => 'Thank you for choosing us!',
            'default_delivery_days' => 7,
            'home_intro_title' => 'Where Every Stitch Tells Your Story',
            'home_intro_text' => 'For years, we have crafted made-to-measure blouses, lehengas, gowns and bridal wear for women who love a perfect fit. Every outfit is cut, stitched and finished by experienced tailors who understand Indian silhouettes, fabrics and detailing.',
            'home_intro_image' => null,
            'home_why_choose' => [
                ['icon' => 'ruler', 'title' => 'Perfect Fit', 'text' => 'Precise measurements kept on record so every outfit fits beautifully.'],
                ['icon' => 'scissors', 'title' => 'Expert Tailors', 'text' => 'Skilled artisans experienced in bridal, designer and everyday wear.'],
                ['icon' => 'sparkles', 'title' => 'Designer Finish', 'text' => 'Hand embroidery, latkans, piping and detailing done in-house.'],
                ['icon' => 'clock', 'title' => 'On-time Delivery', 'text' => 'Clear trial and delivery dates with progress updates on WhatsApp.'],
            ],
            'home_process' => [
                ['title' => 'Book a Visit', 'text' => 'Book an appointment online or simply walk in to discuss your design.'],
                ['title' => 'Measurements', 'text' => 'We take detailed measurements and save them to your profile.'],
                ['title' => 'Design & Fabric', 'text' => 'Choose a design from our gallery or bring your own reference.'],
                ['title' => 'Stitching & Trial', 'text' => 'Our tailors craft your outfit and invite you for a fitting trial.'],
                ['title' => 'Delivery', 'text' => 'Collect your perfectly finished outfit on the promised date.'],
            ],
            'home_stats' => [
                ['value' => '10+', 'label' => 'Years of Experience'],
                ['value' => '5000+', 'label' => 'Happy Customers'],
                ['value' => '300+', 'label' => 'Bridal Outfits'],
            ],
            'footer_about' => 'RajKiran Tailors & Boutique crafts made-to-measure ladies wear — blouses, kurtis, suits, lehengas, gowns and bridal outfits — with care and perfect fitting.',
            'footer_copyright' => '',
            'seo_title' => 'RajKiran Tailors & Boutique | Ladies Tailoring & Designer Boutique',
            'seo_description' => 'Custom blouse stitching, designer lehengas, gowns, kurtis, salwar suits and bridal wear tailored to perfection at RajKiran Tailors & Boutique.',
            'seo_keywords' => 'ladies tailor, blouse stitching, boutique, lehenga stitching, bridal blouse, kurti stitching',
            'seo_og_image' => null,
            'appointment_enabled' => true,
            'appointment_slot_minutes' => 30,
            'appointment_start_time' => '10:00',
            'appointment_end_time' => '20:00',
            'appointment_slot_capacity' => 1,
            'appointment_max_days_ahead' => 60,
            'appointment_closed_days' => [],
            'appointment_purposes' => ['Measurement', 'Design Consultation', 'Trial / Fitting', 'Bridal Consultation', 'Alteration', 'Order Pickup'],
            'notify_whatsapp_enabled' => true,
            'notify_events' => [
                'order_confirmed', 'order_status_updated', 'payment_received', 'payment_reminder',
                'appointment_confirmed', 'appointment_reminder', 'ready_for_delivery', 'order_delivered',
            ],
            'notify_admin_email' => '',
            'low_stock_alerts' => true,
            'whatsapp_phone_number_id' => '',
            'whatsapp_access_token' => '',
            'whatsapp_verify_token' => '',
            'whatsapp_app_secret' => '',
            'whatsapp_api_version' => 'v21.0',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            try {
                if (! Schema::hasTable('settings')) {
                    return [];
                }
            } catch (Throwable) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')
                ->map(fn ($value) => json_decode((string) $value, true))
                ->all();
        });

        return $this->loaded = array_merge(self::defaults(), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? $default;

        if (in_array($key, self::ENCRYPTED, true) && is_string($value) && $value !== '') {
            try {
                return Crypt::decryptString($value);
            } catch (Throwable) {
                return '';
            }
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::ENCRYPTED, true) && is_string($value) && $value !== '') {
                $value = Crypt::encryptString($value);
            }

            Setting::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOL);
    }

    /**
     * Public URL for an uploaded settings image, or null.
     */
    public function imageUrl(string $key): ?string
    {
        $path = $this->get($key);

        return $path ? Storage::disk('public')->url($path) : null;
    }

    public function shopName(): string
    {
        return (string) $this->get('shop_name', 'RajKiran Tailors & Boutique');
    }

    public function whatsappNumber(): string
    {
        return (string) ($this->get('shop_whatsapp') ?: $this->get('shop_phone'));
    }

    public function fullAddress(): string
    {
        return collect([$this->get('shop_address'), $this->get('shop_city'), $this->get('shop_state'), $this->get('shop_pincode')])
            ->filter()->implode(', ');
    }

    public function isNotificationEnabled(string $event): bool
    {
        return $this->bool('notify_whatsapp_enabled') && in_array($event, (array) $this->get('notify_events', []), true);
    }
}
