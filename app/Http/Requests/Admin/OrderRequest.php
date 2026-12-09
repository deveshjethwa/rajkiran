<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\TaxType;
use App\Services\OrderCalculator;
use App\Support\Settings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('orders');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isCreate = $this->isMethod('post');

        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'order_date' => ['required', 'date'],
            'trial_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'status' => [$isCreate ? 'required' : 'nullable', Rule::in([OrderStatus::Pending->value, OrderStatus::Confirmed->value])],
            'priority' => ['required', 'in:normal,urgent'],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('role', 'staff')],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.garment_name' => ['required', 'string', 'max:120'],
            'items.*.category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'items.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'items.*.design_id' => ['nullable', 'integer', 'exists:designs,id'],
            'items.*.measurement_id' => ['nullable', 'integer', Rule::exists('measurements', 'id')->where('customer_id', $this->integer('customer_id'))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.stitching_charge' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'items.*.material_charge' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'items.*.extra_charge' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'items.*.fabric_details' => ['nullable', 'string', 'max:191'],
            'items.*.fabric_color' => ['nullable', 'string', 'max:60'],
            'items.*.fabric_by_customer' => ['nullable', 'boolean'],
            'items.*.instructions' => ['nullable', 'string', 'max:1000'],
            'additional_charges' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'additional_charges_note' => ['nullable', 'string', 'max:191'],
            'discount_type' => ['required', 'in:flat,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0', $this->input('discount_type') === 'percent' ? 'max:100' : 'max:9999999'],
            'tax_type' => ['nullable', Rule::enum(TaxType::class)],
            'gst_rate' => ['nullable', 'numeric', 'min:0', 'max:28'],
            'special_instructions' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'advance_amount' => [$isCreate ? 'nullable' : 'prohibited', 'numeric', 'min:0', 'max:9999999'],
            'advance_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'advance_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('advance_amount')) {
                return;
            }

            $estimate = app(OrderCalculator::class)->calculate(
                $this->input('items', []),
                $this->input('additional_charges'),
                $this->input('discount_type', 'flat'),
                $this->input('discount_value'),
                app(Settings::class)->bool('gst_enabled') ? (TaxType::tryFrom((string) $this->input('tax_type')) ?? TaxType::None) : TaxType::None,
                (float) $this->input('gst_rate', 0),
            );

            if ((float) $this->input('advance_amount') > $estimate['total']) {
                $validator->errors()->add('advance_amount', 'Advance cannot be more than the order total.');
            }
        }];
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->map(fn ($item) => array_merge($item, ['fabric_by_customer' => filter_var($item['fabric_by_customer'] ?? false, FILTER_VALIDATE_BOOL)]))
            ->values()->all();

        $this->merge(['items' => $items, 'priority' => $this->input('priority', 'normal'), 'discount_type' => $this->input('discount_type', 'flat')]);
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one garment to the order.',
            'items.*.garment_name.required' => 'Each garment needs a name.',
            'items.*.stitching_charge.required' => 'Enter the stitching charge for each garment.',
        ];
    }
}
