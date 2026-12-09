<?php

namespace App\Http\Requests\Admin;

use App\Models\MeasurementTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('measurements');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'measurement_template_id' => ['nullable', 'exists:measurement_templates,id'],
            'previous_measurement_id' => ['nullable', Rule::exists('measurements', 'id')->where('customer_id', $customer->id)],
            'title' => ['nullable', 'string', 'max:120'],
            'garment_type' => ['nullable', 'string', 'max:80', 'required_without:measurement_template_id'],
            'unit' => ['required', 'in:in,cm'],
            'measured_on' => ['required', 'date', 'before_or_equal:today'],
            'values' => ['nullable', 'array'],
            'values.*' => ['nullable', 'string', 'max:30'],
            'custom' => ['nullable', 'array', 'max:40'],
            'custom.*.label' => ['nullable', 'string', 'max:60'],
            'custom.*.value' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $template = $this->filled('measurement_template_id') ? MeasurementTemplate::query()->with('fields')->find($this->input('measurement_template_id')) : null;

            if ($template) {
                foreach ($template->fields->where('is_required', true) as $field) {
                    if (blank($this->input("values.{$field->key}"))) {
                        $validator->errors()->add("values.{$field->key}", "{$field->label} is required.");
                    }
                }
            }

            $hasValues = collect($this->input('values', []))->filter(fn ($v) => filled($v))->isNotEmpty()
                || collect($this->input('custom', []))->filter(fn ($c) => filled($c['label'] ?? null) && filled($c['value'] ?? null))->isNotEmpty();

            if (! $hasValues) {
                $validator->errors()->add('values', 'Enter at least one measurement value.');
            }
        }];
    }
}
