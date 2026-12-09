@extends('layouts.admin')
@section('title', $order->exists ? 'Edit '.$order->order_number : 'New Order')

@php
    $initialItems = old('items', $order->exists
        ? $order->items->map(fn ($i) => $i->only(['category_id', 'service_id', 'design_id', 'measurement_id', 'garment_name', 'quantity', 'stitching_charge', 'material_charge', 'extra_charge', 'fabric_details', 'fabric_color', 'fabric_by_customer', 'instructions']))->values()->all()
        : [['category_id' => '', 'service_id' => '', 'design_id' => '', 'measurement_id' => '', 'garment_name' => '', 'quantity' => 1, 'stitching_charge' => '', 'material_charge' => '', 'extra_charge' => '', 'fabric_details' => '', 'fabric_color' => '', 'fabric_by_customer' => true, 'instructions' => '']]);
    $selectedCustomer = $customers->first();
@endphp

@section('content')
    <x-page-header :title="$order->exists ? 'Edit Order '.$order->order_number : 'New Order'" :subtitle="$order->exists ? 'Changes recalculate totals and refresh the invoice.' : 'Order number and invoice are generated automatically.'" :back="$order->exists ? route('admin.orders.show', $order) : route('admin.orders.index')" />

    <form method="POST" enctype="multipart/form-data" action="{{ $order->exists ? route('admin.orders.update', $order) : route('admin.orders.store') }}"
          x-data="orderForm({
              items: @js($initialItems),
              services: @js($services),
              designs: @js($designs),
              customer: @js($selectedCustomer ? ['id' => $selectedCustomer->id, 'label' => $selectedCustomer->name.' · '.$selectedCustomer->phone.' · '.$selectedCustomer->customer_code] : null),
              customerDataUrl: @js(url('admin/customers/__ID__/order-data')),
              lookupUrl: @js(route('admin.customers.lookup')),
              additional: @js(old('additional_charges', $order->additional_charges ?? 0)),
              discountType: @js(old('discount_type', $order->discount_type ?? 'flat')),
              discountValue: @js(old('discount_value', $order->discount_value ?? 0)),
              taxType: @js(old('tax_type', $order->tax_type?->value ?? 'none')),
              gstRate: @js((float) old('gst_rate', $gstRate)),
              gstEnabled: @js($gstEnabled),
              paid: @js((float) ($order->paid_amount ?? 0)),
              advance: @js(old('advance_amount', '')),
          })" class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if($order->exists) @method('PUT') @endif

        <div class="space-y-6 xl:col-span-2">
            {{-- Customer --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Customer</h2><a href="{{ route('admin.customers.create') }}" target="_blank" class="text-sm text-blush-700 hover:underline">+ New customer</a></div>
                <div class="card-body">
                    <input type="hidden" name="customer_id" :value="customer?.id">
                    <div x-show="customer" class="flex items-center justify-between rounded-xl bg-blush-50 px-4 py-3">
                        <span class="flex items-center gap-3"><x-icon name="user" class="text-blush-700" /><span class="font-medium" x-text="customer?.label"></span></span>
                        <button type="button" class="text-sm text-blush-700 hover:underline" @click="customer = null; measurements = []">Change</button>
                    </div>
                    <div x-show="!customer" class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-3 text-ink-400" />
                        <input type="search" x-model="query" @input.debounce.300ms="search()" placeholder="Search customer by name, phone or ID…" class="input pl-10" autocomplete="off">
                        <div x-show="results.length" class="card absolute z-20 mt-1 max-h-72 w-full overflow-y-auto p-1">
                            <template x-for="c in results" :key="c.id">
                                <button type="button" class="flex w-full justify-between rounded-lg px-3 py-2 text-left text-sm hover:bg-cream-100" @click="pick(c)">
                                    <span class="font-medium" x-text="c.name"></span><span class="text-ink-400" x-text="c.phone + ' · ' + c.customer_code"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    @error('customer_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Items --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Garments</h2><button type="button" class="btn btn-outline btn-sm" @click="addItem()"><x-icon name="plus" /> Add garment</button></div>
                <div class="divide-y divide-beige-100">
                    @error('items')<p class="field-error px-5 pt-4">{{ $message }}</p>@enderror
                    <template x-for="(item, i) in items" :key="i">
                        <div class="space-y-4 p-5">
                            <div class="flex items-center justify-between">
                                <p class="font-display text-lg font-semibold">Garment <span x-text="i + 1"></span></p>
                                <button type="button" x-show="items.length > 1" class="btn-icon hover:text-rose-600" @click="items.splice(i, 1)"><x-icon name="trash-2" /></button>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div class="field"><label class="label">Category</label>
                                    <select class="input" :name="'items[' + i + '][category_id]'" x-model="item.category_id">
                                        <option value="">—</option>
                                        @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                                    </select></div>
                                <div class="field"><label class="label">Service</label>
                                    <select class="input" :name="'items[' + i + '][service_id]'" x-model="item.service_id" @change="applyService(item)">
                                        <option value="">—</option>
                                        <template x-for="s in services.filter(s => !item.category_id || !s.category_id || s.category_id == item.category_id)" :key="s.id"><option :value="s.id" x-text="s.name" :selected="s.id == item.service_id"></option></template>
                                    </select></div>
                                <div class="field"><label class="label">Design</label>
                                    <select class="input" :name="'items[' + i + '][design_id]'" x-model="item.design_id">
                                        <option value="">—</option>
                                        <template x-for="d in designs.filter(d => !item.category_id || d.category_id == item.category_id)" :key="d.id"><option :value="d.id" x-text="d.title + (d.design_code ? ' (' + d.design_code + ')' : '')" :selected="d.id == item.design_id"></option></template>
                                    </select></div>
                                <div class="field"><label class="label">Measurement profile</label>
                                    <select class="input" :name="'items[' + i + '][measurement_id]'" x-model="item.measurement_id">
                                        <option value="" x-text="customer ? (measurements.length ? '— Select —' : 'None saved') : 'Select customer first'"></option>
                                        <template x-for="m in measurements" :key="m.id"><option :value="m.id" x-text="m.label" :selected="m.id == item.measurement_id"></option></template>
                                    </select></div>
                                <div class="field sm:col-span-2"><label class="label">Garment name <span class="text-blush-600">*</span></label><input class="input" :name="'items[' + i + '][garment_name]'" x-model="item.garment_name" placeholder="e.g. Bridal blouse with back latkan" required></div>
                                <div class="field"><label class="label">Quantity</label><input type="number" min="1" class="input" :name="'items[' + i + '][quantity]'" x-model.number="item.quantity" required></div>
                                <div class="field"><label class="label">Line total</label><p class="input bg-cream-100 font-medium" x-text="money(lineTotal(item))"></p></div>
                                <div class="field"><label class="label">Stitching ₹ / pc <span class="text-blush-600">*</span></label><input type="number" step="0.01" min="0" class="input" :name="'items[' + i + '][stitching_charge]'" x-model="item.stitching_charge" required></div>
                                <div class="field"><label class="label">Material ₹ / pc</label><input type="number" step="0.01" min="0" class="input" :name="'items[' + i + '][material_charge]'" x-model="item.material_charge"></div>
                                <div class="field"><label class="label">Extra work ₹ / pc</label><input type="number" step="0.01" min="0" class="input" :name="'items[' + i + '][extra_charge]'" x-model="item.extra_charge" placeholder="Embroidery, lining…"></div>
                                <div class="field flex items-end"><label class="flex items-center gap-2 pb-3 text-sm"><input type="hidden" :name="'items[' + i + '][fabric_by_customer]'" value="0"><input type="checkbox" class="checkbox" :name="'items[' + i + '][fabric_by_customer]'" value="1" x-model="item.fabric_by_customer"> Customer's fabric</label></div>
                                <div class="field sm:col-span-2"><label class="label">Fabric details</label><input class="input" :name="'items[' + i + '][fabric_details]'" x-model="item.fabric_details" placeholder="Raw silk, 1 m, with lining"></div>
                                <div class="field sm:col-span-2"><label class="label">Fabric colour</label><input class="input" :name="'items[' + i + '][fabric_color]'" x-model="item.fabric_color"></div>
                                <div class="field sm:col-span-4"><label class="label">Stitching instructions</label><textarea rows="2" class="input" :name="'items[' + i + '][instructions]'" x-model="item.instructions" placeholder="Deep U back neck, elbow sleeves, princess cut, hooks at front…"></textarea></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Notes & images --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Instructions &amp; references</h2></div>
                <div class="card-body grid gap-5 sm:grid-cols-2">
                    <x-textarea name="special_instructions" label="Special instructions (shown to tailor & customer)" :value="$order->special_instructions" rows="3" />
                    <x-textarea name="internal_notes" label="Internal notes (admin only)" :value="$order->internal_notes" rows="3" />
                    <div class="field sm:col-span-2">
                        <label class="label">Reference images</label>
                        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-full file:border-0 file:bg-blush-50 file:px-3 file:py-1 file:text-blush-700">
                        <p class="help">Up to 10 images, 5 MB each. Images are optimised automatically.</p>
                        @error('images.*')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    @if($order->exists && $order->images->isNotEmpty())
                        <div class="flex flex-wrap gap-3 sm:col-span-2">
                            @foreach($order->images as $image)
                                <div class="relative">
                                    <img src="{{ $image->url() }}" class="h-24 w-24 rounded-xl object-cover" alt="">
                                    <button type="submit" form="del-order-img-{{ $image->id }}" class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-rose-600 text-white shadow"><x-icon name="x" class="h-3 w-3" /></button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Schedule</h2></div>
                <div class="card-body space-y-4">
                    <x-input name="order_date" type="date" label="Order date" :value="$order->order_date?->toDateString()" required />
                    <div class="grid grid-cols-2 gap-3">
                        <x-input name="trial_date" type="date" label="Trial date" :value="$order->trial_date?->toDateString()" />
                        <x-input name="delivery_date" type="date" label="Delivery date" :value="$order->delivery_date?->toDateString()" />
                    </div>
                    @unless($order->exists)
                        <x-select name="status" label="Initial status" :options="['pending' => 'Pending', 'confirmed' => 'Confirmed']" :value="$order->status?->value ?? 'pending'" />
                    @endunless
                    <x-select name="priority" label="Priority" :options="['normal' => 'Normal', 'urgent' => 'Urgent']" :value="$order->priority ?? 'normal'" />
                    <x-select name="assigned_to" label="Assign tailor" :options="$tailors->pluck('name', 'id')" :value="$order->assigned_to" placeholder="Unassigned" />
                </div>
            </div>

            <div class="card xl:sticky xl:top-20">
                <div class="card-header"><h2 class="card-title">Billing</h2></div>
                <div class="card-body space-y-4 text-sm">
                    <div class="flex justify-between"><span class="text-ink-500">Garments total</span><span class="font-medium" x-text="money(itemsTotal)"></span></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field"><label class="label">Additional ₹</label><input type="number" step="0.01" min="0" name="additional_charges" x-model="additional" class="input"></div>
                        <div class="field"><label class="label">For</label><input name="additional_charges_note" value="{{ old('additional_charges_note', $order->additional_charges_note) }}" class="input" placeholder="Urgent, courier…"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field"><label class="label">Discount</label><select name="discount_type" x-model="discountType" class="input"><option value="flat">₹ Flat</option><option value="percent">% Percent</option></select></div>
                        <div class="field"><label class="label">Value</label><input type="number" step="0.01" min="0" name="discount_value" x-model="discountValue" class="input"></div>
                    </div>
                    <template x-if="gstEnabled">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="field"><label class="label">GST</label><select name="tax_type" x-model="taxType" class="input">@foreach(\App\Enums\TaxType::options() as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                            <div class="field"><label class="label">Rate %</label><input type="number" step="0.01" min="0" max="28" name="gst_rate" x-model="gstRate" class="input" :disabled="taxType === 'none'"></div>
                        </div>
                    </template>
                    <div class="space-y-2 rounded-xl bg-cream-100 p-4">
                        <div class="flex justify-between" x-show="discount > 0"><span class="text-ink-500">Discount</span><span class="text-emerald-700" x-text="'-' + money(discount)"></span></div>
                        <div class="flex justify-between"><span class="text-ink-500">Taxable value</span><span x-text="money(taxable)"></span></div>
                        <template x-if="taxType === 'intra_state' && gstEnabled"><div class="space-y-2"><div class="flex justify-between"><span class="text-ink-500" x-text="'CGST ' + (gstRate / 2) + '%'"></span><span x-text="money(cgst)"></span></div><div class="flex justify-between"><span class="text-ink-500" x-text="'SGST ' + (gstRate / 2) + '%'"></span><span x-text="money(sgst)"></span></div></div></template>
                        <template x-if="taxType === 'inter_state' && gstEnabled"><div class="flex justify-between"><span class="text-ink-500" x-text="'IGST ' + gstRate + '%'"></span><span x-text="money(igst)"></span></div></template>
                        <div class="flex justify-between border-t border-beige-200 pt-2 font-display text-2xl font-semibold"><span>Total</span><span class="text-blush-700" x-text="money(total)"></span></div>
                        @if($order->exists)
                            <div class="flex justify-between"><span class="text-ink-500">Already paid</span><span x-text="money(paid)"></span></div>
                            <div class="flex justify-between font-medium" :class="total - paid < 0 ? 'text-rose-600' : ''"><span>Balance</span><span x-text="money(total - paid)"></span></div>
                        @endif
                    </div>
                    @unless($order->exists)
                        <div class="space-y-3 rounded-xl border border-dashed border-gold-300 p-4">
                            <p class="label">Advance payment</p>
                            <div class="grid grid-cols-2 gap-3">
                                <input type="number" step="0.01" min="0" name="advance_amount" x-model="advance" class="input" placeholder="₹ 0">
                                <select name="advance_method" class="input">@foreach($paymentMethods as $v => $l)<option value="{{ $v }}" @selected(old('advance_method') === $v)>{{ $l }}</option>@endforeach</select>
                            </div>
                            <input name="advance_reference" value="{{ old('advance_reference') }}" class="input" placeholder="UPI / transaction reference (optional)">
                            @error('advance_amount')<p class="field-error">{{ $message }}</p>@enderror
                            <div class="flex justify-between text-sm font-medium"><span>Balance after advance</span><span x-text="money(Math.max(0, total - (parseFloat(advance) || 0)))"></span></div>
                        </div>
                    @endunless
                    <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> {{ $order->exists ? 'Update order' : 'Create order & invoice' }}</button>
                </div>
            </div>
        </div>
    </form>

    @if($order->exists)
        @foreach($order->images as $image)
            <form method="POST" action="{{ route('admin.orders.images.destroy', [$order, $image]) }}" data-ajax data-confirm="Remove this image?" class="hidden" id="del-order-img-{{ $image->id }}">@csrf @method('DELETE')</form>
        @endforeach
    @endif

    @push('scripts')
    <script>
        function orderForm(config) {
            const paise = (v) => Math.round((parseFloat(v) || 0) * 100);
            return {
                ...config,
                query: '', results: [], measurements: [],
                init() {
                    this.items = this.items.map(i => ({ ...i, fabric_by_customer: i.fabric_by_customer === true || i.fabric_by_customer === 1 || i.fabric_by_customer === '1' }));
                    if (this.customer) this.loadCustomer(this.customer.id);
                },
                async search() {
                    if (this.query.length < 2) { this.results = []; return; }
                    const res = await fetch(this.lookupUrl + '?q=' + encodeURIComponent(this.query), { headers: { Accept: 'application/json' } });
                    this.results = await res.json();
                },
                pick(c) { this.customer = { id: c.id, label: `${c.name} · ${c.phone} · ${c.customer_code}` }; this.results = []; this.query = ''; this.loadCustomer(c.id); },
                async loadCustomer(id) {
                    const res = await fetch(this.customerDataUrl.replace('__ID__', id), { headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    this.measurements = data.measurements || [];
                },
                addItem() { this.items.push({ category_id: '', service_id: '', design_id: '', measurement_id: '', garment_name: '', quantity: 1, stitching_charge: '', material_charge: '', extra_charge: '', fabric_details: '', fabric_color: '', fabric_by_customer: true, instructions: '' }); },
                applyService(item) {
                    const s = this.services.find(s => s.id == item.service_id);
                    if (!s) return;
                    if (!item.stitching_charge) item.stitching_charge = s.base_price;
                    if (!item.garment_name) item.garment_name = s.name;
                    if (!item.category_id && s.category_id) item.category_id = s.category_id;
                },
                lineTotalPaise(i) { const q = Math.max(1, parseInt(i.quantity) || 1); return (paise(i.stitching_charge) + paise(i.material_charge) + paise(i.extra_charge)) * q; },
                lineTotal(i) { return this.lineTotalPaise(i) / 100; },
                get itemsPaise() { return this.items.reduce((s, i) => s + this.lineTotalPaise(i), 0); },
                get itemsTotal() { return this.itemsPaise / 100; },
                get grossPaise() { return this.itemsPaise + Math.max(0, paise(this.additional)); },
                get discountPaise() {
                    const d = this.discountType === 'percent' ? Math.round(this.grossPaise * Math.min(100, Math.max(0, parseFloat(this.discountValue) || 0)) / 100) : paise(this.discountValue);
                    return Math.min(Math.max(0, d), this.grossPaise);
                },
                get discount() { return this.discountPaise / 100; },
                get taxablePaise() { return this.grossPaise - this.discountPaise; },
                get taxable() { return this.taxablePaise / 100; },
                get rate() { return this.gstEnabled ? Math.max(0, parseFloat(this.gstRate) || 0) : 0; },
                get cgst() { return this.gstEnabled && this.taxType === 'intra_state' ? Math.round(this.taxablePaise * (Math.round(this.rate / 2 * 100) / 100) / 100) / 100 : 0; },
                get sgst() { return this.cgst; },
                get igst() { return this.gstEnabled && this.taxType === 'inter_state' ? Math.round(this.taxablePaise * this.rate / 100) / 100 : 0; },
                get total() { return Math.round(this.taxablePaise + (this.cgst + this.sgst + this.igst) * 100) / 100; },
                money(v) { return '₹' + (Number(v) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
            };
        }
    </script>
    @endpush
@endsection
