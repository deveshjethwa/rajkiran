<?php

namespace App\Models;

use Database\Factories\MeasurementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A measurement record is immutable once saved. Edits are stored as new
 * records linked through previous_measurement_id so history is preserved.
 *
 * @property array<int, array{key: string, label: string, value: string|float|null}> $values
 */
#[Fillable(['customer_id', 'measurement_template_id', 'previous_measurement_id', 'title', 'garment_type', 'unit', 'measured_on', 'values', 'notes', 'taken_by'])]
class Measurement extends Model
{
    /** @use HasFactory<MeasurementFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['measured_on' => 'date', 'values' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MeasurementTemplate::class, 'measurement_template_id');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_measurement_id');
    }

    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    public function unitLabel(): string
    {
        return $this->unit === 'cm' ? 'cm' : 'inch';
    }

    /**
     * @return array<string, string|float|null>
     */
    public function valueMap(): array
    {
        return collect($this->values)->mapWithKeys(fn ($v) => [$v['key'] => $v['value']])->all();
    }

    /**
     * Value converted to the requested unit.
     */
    public function valueIn(string $key, string $unit): ?float
    {
        $raw = $this->valueMap()[$key] ?? null;

        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return null;
        }

        $value = (float) $raw;

        if ($this->unit === $unit) {
            return round($value, 2);
        }

        return round($unit === 'cm' ? $value * 2.54 : $value / 2.54, 2);
    }
}
