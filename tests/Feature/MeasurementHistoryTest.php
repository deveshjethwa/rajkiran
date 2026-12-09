<?php

use App\Models\Customer;
use App\Models\Measurement;
use App\Models\MeasurementTemplate;
use App\Models\User;
use Database\Seeders\MeasurementTemplateSeeder;

test('saving new measurements keeps the previous record untouched', function () {
    $this->seed(MeasurementTemplateSeeder::class);
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create();
    $template = MeasurementTemplate::query()->where('name', 'Blouse')->firstOrFail();
    $firstKey = $template->fields()->orderBy('sort_order')->value('key');

    $post = fn (string $value, ?int $previous = null) => $this->actingAs($admin)->post(route('admin.measurements.store', $customer), [
        'measurement_template_id' => $template->id,
        'previous_measurement_id' => $previous,
        'unit' => 'in',
        'measured_on' => today()->toDateString(),
        'values' => [$firstKey => $value],
        'custom' => [['label' => 'Dori length', 'value' => '12']],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $post('34');
    $first = Measurement::query()->firstOrFail();
    $post('35', $first->id);

    expect($customer->measurements()->count())->toBe(2)
        ->and($first->refresh()->valueMap()[$firstKey])->toBe('34')
        ->and(Measurement::query()->latest('id')->first()->valueMap()[$firstKey])->toBe('35')
        ->and(collect($first->values)->firstWhere('custom', true)['label'])->toBe('Dori length');
});

test('measurements can be shown in centimetres', function () {
    $measurement = Measurement::factory()->create();

    expect($measurement->valueIn('bust', 'cm'))->toEqual(86.36);
});
