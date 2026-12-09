<?php

namespace App\Http\Controllers\Admin;

use App\Enums\NotificationEvent;
use App\Enums\TaxType;
use App\Http\Controllers\Controller;
use App\Support\GoogleMapsLink;
use App\Support\ImageUploader;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const TABS = [
        'general' => 'Shop & Branding',
        'contact' => 'Contact & Hours',
        'homepage' => 'Homepage Content',
        'billing' => 'Currency, GST & Invoices',
        'appointments' => 'Appointments',
        'notifications' => 'Notifications & WhatsApp',
        'seo' => 'SEO & Footer',
    ];

    public function __construct(protected Settings $settings, protected ImageUploader $uploader) {}

    public function edit(string $tab = 'general'): View
    {
        abort_unless(array_key_exists($tab, self::TABS), 404);

        return view('admin.settings.edit', [
            'tab' => $tab,
            'tabs' => self::TABS,
            's' => $this->settings,
            'events' => NotificationEvent::cases(),
            'taxTypes' => TaxType::options(),
            'webhookUrl' => route('webhooks.whatsapp'),
        ]);
    }

    public function update(Request $request, string $tab): RedirectResponse
    {
        abort_unless(array_key_exists($tab, self::TABS), 404);

        $values = match ($tab) {
            'general' => $this->general($request),
            'contact' => $this->contact($request),
            'homepage' => $this->homepage($request),
            'billing' => $this->billing($request),
            'appointments' => $this->appointments($request),
            'notifications' => $this->notifications($request),
            'seo' => $this->seo($request),
        };

        $this->settings->set($values);

        return redirect()->route('admin.settings.edit', $tab)->with('success', self::TABS[$tab].' settings saved.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function general(Request $request): array
    {
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_tagline' => ['nullable', 'string', 'max:191'],
            'shop_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'shop_favicon' => ['nullable', 'file', 'mimes:png,ico,jpg,jpeg,svg', 'max:512'],
        ]);

        $data['shop_logo'] = $this->uploader->replace($request->file('shop_logo'), $this->settings->get('shop_logo'), 'branding', 600);
        $data['shop_favicon'] = $this->uploader->replace($request->file('shop_favicon'), $this->settings->get('shop_favicon'), 'branding', 128);

        if ($request->boolean('remove_logo')) {
            $this->uploader->delete($this->settings->get('shop_logo'));
            $data['shop_logo'] = null;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function contact(Request $request): array
    {
        $data = $request->validate([
            'shop_phone' => ['nullable', 'string', 'max:20'],
            'shop_alt_phone' => ['nullable', 'string', 'max:20'],
            'shop_whatsapp' => ['nullable', 'string', 'max:20'],
            'shop_email' => ['nullable', 'email', 'max:191'],
            'shop_address' => ['nullable', 'string', 'max:500'],
            'shop_city' => ['nullable', 'string', 'max:100'],
            'shop_state' => ['nullable', 'string', 'max:100'],
            'shop_pincode' => ['nullable', 'string', 'max:10'],
            'shop_map_link' => ['nullable', 'url', 'max:2000', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! GoogleMapsLink::isGoogleMapsUrl((string) $value)) {
                    $fail('Paste a Google Maps link (for example https://maps.app.goo.gl/...).');
                }
            }],
            'opening_hours' => ['nullable', 'array'],
            'opening_hours.*.day' => ['nullable', 'string', 'max:60'],
            'opening_hours.*.hours' => ['nullable', 'string', 'max:60'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
            'social_pinterest' => ['nullable', 'url', 'max:255'],
        ]);

        $data += $this->mapLocation($data['shop_map_link'] ?? null);
        $data['opening_hours'] = collect($data['opening_hours'] ?? [])->filter(fn ($row) => filled($row['day'] ?? null))->values()->all();

        return $data;
    }

    /**
     * Resolve the pasted Google Maps link into a pinned location, embed and directions URL.
     *
     * @return array<string, mixed>
     */
    protected function mapLocation(?string $link): array
    {
        if (blank($link)) {
            return ['shop_map_embed' => '', 'shop_map_directions' => '', 'shop_map_lat' => null, 'shop_map_lng' => null];
        }

        if ($link === $this->settings->get('shop_map_link') && $this->settings->get('shop_map_embed')) {
            return [];
        }

        $location = GoogleMapsLink::resolve($link);

        if ($location === null) {
            throw ValidationException::withMessages(['shop_map_link' => 'We could not find a location in that link. Open the place in Google Maps, tap Share and paste the link here.']);
        }

        return [
            'shop_map_embed' => $location['embed'],
            'shop_map_directions' => $location['directions'],
            'shop_map_lat' => $location['lat'],
            'shop_map_lng' => $location['lng'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function homepage(Request $request): array
    {
        $data = $request->validate([
            'home_intro_title' => ['nullable', 'string', 'max:150'],
            'home_intro_text' => ['nullable', 'string', 'max:2000'],
            'home_intro_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'home_why_choose' => ['nullable', 'array', 'max:8'],
            'home_why_choose.*.icon' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9\-]*$/'],
            'home_why_choose.*.title' => ['nullable', 'string', 'max:80'],
            'home_why_choose.*.text' => ['nullable', 'string', 'max:255'],
            'home_process' => ['nullable', 'array', 'max:8'],
            'home_process.*.title' => ['nullable', 'string', 'max:80'],
            'home_process.*.text' => ['nullable', 'string', 'max:255'],
            'home_stats' => ['nullable', 'array', 'max:4'],
            'home_stats.*.value' => ['nullable', 'string', 'max:20'],
            'home_stats.*.label' => ['nullable', 'string', 'max:60'],
        ]);

        $data['home_intro_image'] = $this->uploader->replace($request->file('home_intro_image'), $this->settings->get('home_intro_image'), 'homepage');

        foreach (['home_why_choose', 'home_process', 'home_stats'] as $key) {
            $data[$key] = collect($data[$key] ?? [])->filter(fn ($row) => filled($row['title'] ?? $row['label'] ?? null))->values()->all();
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function billing(Request $request): array
    {
        $data = $request->validate([
            'currency_code' => ['required', 'string', 'size:3'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'gst_default_type' => ['required', Rule::enum(TaxType::class)],
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'order_prefix' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9\-]+$/'],
            'invoice_prefix' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9\-]+$/'],
            'receipt_prefix' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9\-]+$/'],
            'customer_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-]+$/'],
            'default_delivery_days' => ['required', 'integer', 'min:1', 'max:120'],
            'invoice_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_footer' => ['nullable', 'string', 'max:255'],
        ], ['gstin.regex' => 'Enter a valid 15-character GSTIN.']);

        $data['gst_enabled'] = $request->boolean('gst_enabled');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function appointments(Request $request): array
    {
        $data = $request->validate([
            'appointment_slot_minutes' => ['required', 'integer', 'in:15,20,30,45,60,90,120'],
            'appointment_start_time' => ['required', 'date_format:H:i'],
            'appointment_end_time' => ['required', 'date_format:H:i', 'after:appointment_start_time'],
            'appointment_slot_capacity' => ['required', 'integer', 'min:1', 'max:10'],
            'appointment_max_days_ahead' => ['required', 'integer', 'min:1', 'max:365'],
            'appointment_closed_days' => ['nullable', 'array'],
            'appointment_closed_days.*' => ['integer', 'between:0,6'],
            'appointment_purposes' => ['required', 'string', 'max:1000'],
        ]);

        $data['appointment_enabled'] = $request->boolean('appointment_enabled');
        $data['appointment_closed_days'] = array_map('intval', $data['appointment_closed_days'] ?? []);
        $data['appointment_purposes'] = collect(preg_split('/\R/', $data['appointment_purposes']))->map(fn ($p) => trim($p))->filter()->unique()->values()->all();

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function notifications(Request $request): array
    {
        $data = $request->validate([
            'notify_events' => ['nullable', 'array'],
            'notify_events.*' => [Rule::enum(NotificationEvent::class)],
            'notify_admin_email' => ['nullable', 'email'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:40', 'regex:/^[0-9]*$/'],
            'whatsapp_access_token' => ['nullable', 'string', 'max:1000'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:100'],
            'whatsapp_app_secret' => ['nullable', 'string', 'max:200'],
            'whatsapp_api_version' => ['required', 'string', 'regex:/^v\d+\.\d+$/'],
        ]);

        $data['notify_whatsapp_enabled'] = $request->boolean('notify_whatsapp_enabled');
        $data['low_stock_alerts'] = $request->boolean('low_stock_alerts');
        $data['notify_events'] = array_values($data['notify_events'] ?? []);

        // Secrets are write-only: blank input keeps the stored value.
        foreach (['whatsapp_access_token', 'whatsapp_app_secret'] as $secret) {
            if (blank($data[$secret] ?? null)) {
                unset($data[$secret]);
            }
        }

        if ($request->boolean('clear_whatsapp_credentials')) {
            $data['whatsapp_access_token'] = '';
            $data['whatsapp_app_secret'] = '';
            $data['whatsapp_phone_number_id'] = '';
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function seo(Request $request): array
    {
        $data = $request->validate([
            'seo_title' => ['nullable', 'string', 'max:191'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'seo_keywords' => ['nullable', 'string', 'max:500'],
            'seo_og_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'footer_about' => ['nullable', 'string', 'max:1000'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],
        ]);

        $data['seo_og_image'] = $this->uploader->replace($request->file('seo_og_image'), $this->settings->get('seo_og_image'), 'branding', 1200);

        return $data;
    }
}
