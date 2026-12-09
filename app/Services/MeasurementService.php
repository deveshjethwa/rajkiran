<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Measurement;
use App\Models\MeasurementTemplate;
use App\Models\User;

class MeasurementService
{
    /**
     * Save a new measurement record. Measurements are never overwritten; a
     * "revision" is a new record pointing to the measurement it replaces.
     *
     * @param  array{measurement_template_id?: int|null, previous_measurement_id?: int|null, title?: string|null, garment_type?: string|null, unit: string, measured_on: string, notes?: string|null, values?: array<string, mixed>, custom?: list<array{label?: string|null, value?: string|null}>}  $data
     */
    public function create(Customer $customer, array $data, ?User $actor): Measurement
    {
        $template = isset($data['measurement_template_id'])
            ? MeasurementTemplate::query()->with('fields')->find($data['measurement_template_id'])
            : null;

        $values = [];

        if ($template) {
            foreach ($template->fields as $field) {
                $values[] = [
                    'key' => $field->key,
                    'label' => $field->label,
                    'value' => $this->clean($data['values'][$field->key] ?? null),
                ];
            }
        }

        foreach ($data['custom'] ?? [] as $index => $custom) {
            $label = trim((string) ($custom['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $values[] = [
                'key' => 'custom_'.($index + 1).'_'.str($label)->slug('_')->limit(40, ''),
                'label' => $label,
                'value' => $this->clean($custom['value'] ?? null),
                'custom' => true,
            ];
        }

        $garment = ($data['garment_type'] ?? null) ?: ($template?->name ?? 'Custom');

        return $customer->measurements()->create([
            'measurement_template_id' => $template?->id,
            'previous_measurement_id' => $data['previous_measurement_id'] ?? null,
            'title' => ($data['title'] ?? null) ?: $garment.' - '.now()->format('d M Y'),
            'garment_type' => $garment,
            'unit' => $data['unit'],
            'measured_on' => $data['measured_on'],
            'values' => $values,
            'notes' => $data['notes'] ?? null,
            'taken_by' => $actor?->id,
        ]);
    }

    /**
     * Side-by-side comparison of two measurement records in the given unit.
     *
     * @return list<array{label: string, current: float|string|null, previous: float|string|null, difference: float|null}>
     */
    public function compare(Measurement $current, ?Measurement $previous, string $unit): array
    {
        $rows = [];
        $previousLabels = $previous ? collect($previous->values)->keyBy('key') : collect();

        foreach ($current->values as $value) {
            $now = $current->valueIn($value['key'], $unit) ?? $value['value'];
            $before = $previous ? ($previous->valueIn($value['key'], $unit) ?? ($previousLabels[$value['key']]['value'] ?? null)) : null;

            $rows[] = [
                'label' => $value['label'],
                'current' => $now,
                'previous' => $before,
                'difference' => is_numeric($now) && is_numeric($before) ? round((float) $now - (float) $before, 2) : null,
            ];
        }

        if ($previous) {
            $currentKeys = collect($current->values)->pluck('key');
            foreach ($previous->values as $value) {
                if (! $currentKeys->contains($value['key'])) {
                    $rows[] = ['label' => $value['label'], 'current' => null, 'previous' => $previous->valueIn($value['key'], $unit) ?? $value['value'], 'difference' => null];
                }
            }
        }

        return $rows;
    }

    protected function clean(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === null || $value === '' ? null : (string) $value;
    }
}
