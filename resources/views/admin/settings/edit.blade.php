@extends('layouts.admin')
@section('title', 'Settings · '.$tabs[$tab])

@section('content')
    <x-page-header title="Settings" subtitle="Everything shown on the website and printed documents comes from here." />

    <div class="grid gap-6 lg:grid-cols-[220px_1fr]">
        <nav class="card h-max space-y-0.5 p-2 lg:sticky lg:top-24">
            @foreach($tabs as $key => $label)
                <a href="{{ route('admin.settings.edit', $key) }}" @class(['side-link', 'active' => $tab === $key])>{{ $label }}</a>
            @endforeach
        </nav>

        <form method="POST" action="{{ route('admin.settings.update', $tab) }}" enctype="multipart/form-data" class="card">
            @csrf @method('PUT')
            <div class="card-header"><h2 class="card-title">{{ $tabs[$tab] }}</h2></div>
            <div class="card-body space-y-5">
                @switch($tab)
                    @case('general')
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="shop_name" label="Shop name" :value="$s->get('shop_name')" required />
                            <x-input name="shop_tagline" label="Tagline" :value="$s->get('shop_tagline')" />
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                @if($s->imageUrl('shop_logo'))<img src="{{ $s->imageUrl('shop_logo') }}" class="mb-3 h-16 rounded-lg bg-cream-100 object-contain p-2" alt="Logo">@endif
                                <x-input name="shop_logo" type="file" label="Logo" accept="image/*" help="PNG/SVG with transparent background works best." />
                                @if($s->get('shop_logo'))<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1" class="checkbox"> Remove logo (use text logo)</label>@endif
                            </div>
                            <div>
                                @if($s->imageUrl('shop_favicon'))<img src="{{ $s->imageUrl('shop_favicon') }}" class="mb-3 h-10 w-10 rounded" alt="Favicon">@endif
                                <x-input name="shop_favicon" type="file" label="Favicon" accept=".png,.ico,.jpg,.jpeg,.svg" />
                            </div>
                        </div>
                        @break

                    @case('contact')
                        <div class="grid gap-5 sm:grid-cols-3">
                            <x-input name="shop_phone" label="Phone" :value="$s->get('shop_phone')" />
                            <x-input name="shop_alt_phone" label="Alternate phone" :value="$s->get('shop_alt_phone')" />
                            <x-input name="shop_whatsapp" label="WhatsApp number" :value="$s->get('shop_whatsapp')" help="With country code, e.g. 919876543210" />
                        </div>
                        <x-input name="shop_email" type="email" label="Email" :value="$s->get('shop_email')" />
                        <x-textarea name="shop_address" label="Address" :value="$s->get('shop_address')" rows="2" />
                        <div class="grid gap-5 sm:grid-cols-3">
                            <x-input name="shop_city" label="City" :value="$s->get('shop_city')" />
                            <x-input name="shop_state" label="State" :value="$s->get('shop_state')" />
                            <x-input name="shop_pincode" label="PIN code" :value="$s->get('shop_pincode')" />
                        </div>
                        <div>
                            <x-input name="shop_map_link" type="url" label="Google Maps link" :value="$s->get('shop_map_link')" placeholder="https://maps.app.goo.gl/..." help="Open your shop in Google Maps, tap Share, copy the link and paste it here. The map and directions button are created automatically." />
                            @if($s->get('shop_map_embed'))
                                <div class="mt-3 overflow-hidden rounded-2xl border border-beige-200"><iframe src="{{ $s->get('shop_map_embed') }}" class="h-56 w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Shop location preview"></iframe></div>
                                <p class="help mt-2 flex items-center gap-1"><x-icon name="map-pin" class="h-3.5 w-3.5" /> Pinned at {{ $s->get('shop_map_lat') }}, {{ $s->get('shop_map_lng') }} · <a href="{{ $s->get('shop_map_directions') }}" target="_blank" rel="noopener" class="text-blush-700 underline">Test directions</a></p>
                            @endif
                        </div>
                        <div x-data="{ rows: @js(old('opening_hours', $s->get('opening_hours') ?: [])) }">
                            <label class="label">Opening hours</label>
                            <template x-for="(row, i) in rows" :key="i">
                                <div class="mb-2 flex gap-2">
                                    <input class="input" :name="`opening_hours[${i}][day]`" x-model="row.day" placeholder="Monday - Saturday">
                                    <input class="input" :name="`opening_hours[${i}][hours]`" x-model="row.hours" placeholder="10:00 AM - 8:00 PM">
                                    <button type="button" class="btn-icon" @click="rows.splice(i, 1)"><x-icon name="trash-2" /></button>
                                </div>
                            </template>
                            <button type="button" class="btn btn-outline btn-sm" @click="rows.push({ day: '', hours: '' })"><x-icon name="plus" /> Add row</button>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="social_instagram" type="url" label="Instagram URL" :value="$s->get('social_instagram')" />
                            <x-input name="social_facebook" type="url" label="Facebook URL" :value="$s->get('social_facebook')" />
                            <x-input name="social_youtube" type="url" label="YouTube URL" :value="$s->get('social_youtube')" />
                            <x-input name="social_pinterest" type="url" label="Pinterest URL" :value="$s->get('social_pinterest')" />
                        </div>
                        @break

                    @case('homepage')
                        <x-input name="home_intro_title" label="Introduction heading" :value="$s->get('home_intro_title')" />
                        <x-textarea name="home_intro_text" label="Introduction text" :value="$s->get('home_intro_text')" rows="4" />
                        <div>
                            @if($s->imageUrl('home_intro_image'))<img src="{{ $s->imageUrl('home_intro_image') }}" class="mb-3 h-28 rounded-xl object-cover" alt="">@endif
                            <x-input name="home_intro_image" type="file" label="Introduction image" accept="image/*" />
                        </div>
                        @foreach([
                            'home_why_choose' => ['Why choose us', ['icon' => 'Icon (lucide name)', 'title' => 'Title', 'text' => 'Text'], 8],
                            'home_process' => ['Our process', ['title' => 'Step title', 'text' => 'Description'], 8],
                            'home_stats' => ['Statistics', ['value' => 'Value (e.g. 10+)', 'label' => 'Label'], 4],
                        ] as $key => [$heading, $cols, $max])
                            <div class="rounded-2xl border border-beige-200 p-4" x-data="{ rows: @js(old($key, $s->get($key) ?: [])) }">
                                <p class="label">{{ $heading }}</p>
                                <template x-for="(row, i) in rows" :key="i">
                                    <div class="mb-2 flex flex-wrap gap-2 sm:flex-nowrap">
                                        @foreach($cols as $col => $ph)
                                            <input class="input {{ $col === 'text' ? 'sm:flex-[2]' : '' }}" :name="`{{ $key }}[${i}][{{ $col }}]`" x-model="row.{{ $col }}" placeholder="{{ $ph }}">
                                        @endforeach
                                        <button type="button" class="btn-icon" @click="rows.splice(i, 1)"><x-icon name="trash-2" /></button>
                                    </div>
                                </template>
                                <button type="button" class="btn btn-outline btn-sm" x-show="rows.length < {{ $max }}" @click="rows.push({})"><x-icon name="plus" /> Add</button>
                            </div>
                        @endforeach
                        @break

                    @case('billing')
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="currency_code" label="Currency code" :value="$s->get('currency_code')" required />
                            <x-input name="currency_symbol" label="Currency symbol" :value="$s->get('currency_symbol')" required />
                        </div>
                        <x-checkbox name="gst_enabled" label="Charge GST on orders" help="When enabled, new orders default to the tax type and rate below." :checked="$s->bool('gst_enabled')" />
                        <div class="grid gap-5 sm:grid-cols-3">
                            <x-input name="gstin" label="GSTIN" :value="$s->get('gstin')" />
                            <x-select name="gst_default_type" label="Default tax type" :options="$taxTypes" :value="$s->get('gst_default_type')" />
                            <x-input name="gst_rate" type="number" step="0.01" label="GST rate %" :value="$s->get('gst_rate')" required />
                        </div>
                        <div class="grid gap-5 sm:grid-cols-4">
                            <x-input name="order_prefix" label="Order prefix" :value="$s->get('order_prefix')" required />
                            <x-input name="invoice_prefix" label="Invoice prefix" :value="$s->get('invoice_prefix')" required />
                            <x-input name="receipt_prefix" label="Receipt prefix" :value="$s->get('receipt_prefix')" required />
                            <x-input name="customer_prefix" label="Customer ID prefix" :value="$s->get('customer_prefix')" required />
                        </div>
                        <x-input name="default_delivery_days" type="number" min="1" label="Default delivery time (days)" :value="$s->get('default_delivery_days')" required />
                        <x-textarea name="invoice_terms" label="Invoice terms & conditions" :value="$s->get('invoice_terms')" rows="4" />
                        <x-input name="invoice_footer" label="Invoice footer note" :value="$s->get('invoice_footer')" />
                        @break

                    @case('appointments')
                        <x-checkbox name="appointment_enabled" label="Accept online appointment bookings" :checked="$s->bool('appointment_enabled')" />
                        <div class="grid gap-5 sm:grid-cols-3">
                            <x-input name="appointment_start_time" type="time" label="First slot" :value="$s->get('appointment_start_time')" required />
                            <x-input name="appointment_end_time" type="time" label="Closing time" :value="$s->get('appointment_end_time')" required />
                            <x-select name="appointment_slot_minutes" label="Slot length" :options="collect([15, 20, 30, 45, 60, 90, 120])->mapWithKeys(fn ($m) => [$m => $m.' minutes'])->all()" :value="$s->get('appointment_slot_minutes')" />
                            <x-input name="appointment_slot_capacity" type="number" min="1" max="10" label="Bookings per slot" :value="$s->get('appointment_slot_capacity')" required />
                            <x-input name="appointment_max_days_ahead" type="number" min="1" label="Bookable days ahead" :value="$s->get('appointment_max_days_ahead')" required />
                        </div>
                        <div>
                            <p class="label">Closed on</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $i => $day)
                                    <label class="flex items-center gap-2 rounded-xl border border-beige-200 px-3 py-2 text-sm"><input type="checkbox" class="checkbox" name="appointment_closed_days[]" value="{{ $i }}" @checked(in_array($i, $s->get('appointment_closed_days') ?? [], true))> {{ $day }}</label>
                                @endforeach
                            </div>
                        </div>
                        <x-textarea name="appointment_purposes" label="Visit purposes (one per line)" :value="implode(PHP_EOL, $s->get('appointment_purposes') ?? [])" rows="6" required />
                        @break

                    @case('notifications')
                        <x-checkbox name="notify_whatsapp_enabled" label="Send WhatsApp notifications to customers" :checked="$s->bool('notify_whatsapp_enabled')" />
                        <div>
                            <p class="label">Automatic messages</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach($events as $event)
                                    <label class="flex items-center gap-2 rounded-xl border border-beige-200 px-3 py-2 text-sm"><input type="checkbox" class="checkbox" name="notify_events[]" value="{{ $event->value }}" @checked(in_array($event->value, $s->get('notify_events') ?? [], true))> {{ $event->label() }}</label>
                                @endforeach
                            </div>
                        </div>
                        <x-input name="notify_admin_email" type="email" label="Admin alert email (optional)" :value="$s->get('notify_admin_email')" />
                        <x-checkbox name="low_stock_alerts" label="Low stock alerts in the admin panel" :checked="$s->bool('low_stock_alerts')" />

                        <div class="rounded-2xl border border-beige-200 p-5">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <p class="font-display text-xl font-semibold">WhatsApp Business Cloud API</p>
                                @if(app(\App\Services\WhatsAppService::class)->isConfigured())<x-badge color="emerald">Connected</x-badge>@else<x-badge color="amber">Not configured: click-to-chat mode</x-badge>@endif
                            </div>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-input name="whatsapp_phone_number_id" label="Phone number ID" :value="$s->get('whatsapp_phone_number_id')" />
                                <x-input name="whatsapp_api_version" label="Graph API version" :value="$s->get('whatsapp_api_version')" required />
                                <x-input name="whatsapp_access_token" type="password" label="Permanent access token" :placeholder="$s->get('whatsapp_access_token') ? '•••••••• saved (leave blank to keep)' : ''" autocomplete="off" />
                                <x-input name="whatsapp_app_secret" type="password" label="App secret (webhook signature)" :placeholder="$s->get('whatsapp_app_secret') ? '•••••••• saved (leave blank to keep)' : ''" autocomplete="off" />
                                <x-input name="whatsapp_verify_token" label="Webhook verify token" :value="$s->get('whatsapp_verify_token')" />
                                <div class="field"><label class="label">Webhook callback URL</label><div class="flex gap-2"><input class="input" readonly value="{{ $webhookUrl }}"><button type="button" class="btn btn-outline" data-copy="{{ $webhookUrl }}"><x-icon name="copy" /></button></div></div>
                            </div>
                            <p class="help mt-3">Tokens are stored encrypted. Subscribe the webhook to the <code>messages</code> field so delivery and read receipts update automatically.</p>
                            @if($s->get('whatsapp_access_token'))<label class="mt-3 flex items-center gap-2 text-sm text-rose-700"><input type="checkbox" name="clear_whatsapp_credentials" value="1" class="checkbox"> Remove saved API credentials</label>@endif
                        </div>
                        @break

                    @case('seo')
                        <x-input name="seo_title" label="Default page title" :value="$s->get('seo_title')" />
                        <x-textarea name="seo_description" label="Meta description" :value="$s->get('seo_description')" rows="3" />
                        <x-input name="seo_keywords" label="Keywords" :value="$s->get('seo_keywords')" />
                        <div>
                            @if($s->imageUrl('seo_og_image'))<img src="{{ $s->imageUrl('seo_og_image') }}" class="mb-3 h-24 rounded-xl object-cover" alt="">@endif
                            <x-input name="seo_og_image" type="file" label="Social share image" accept="image/*" help="1200×630 recommended." />
                        </div>
                        <x-textarea name="footer_about" label="Footer about text" :value="$s->get('footer_about')" rows="3" />
                        <x-input name="footer_copyright" label="Copyright line" :value="$s->get('footer_copyright')" placeholder="Leave blank for automatic" />
                        @break
                @endswitch
            </div>
            <div class="border-t border-beige-100 p-5"><button class="btn btn-primary"><x-icon name="save" /> Save settings</button></div>
        </form>
    </div>
@endsection
