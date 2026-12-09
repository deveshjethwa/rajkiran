<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Measurement;
use App\Services\MeasurementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MeasurementController extends Controller
{
    public function index(Request $request): View
    {
        $measurements = DashboardController::customer($request)->measurements()
            ->latest('measured_on')->latest('id')->get()->groupBy('garment_type');

        return view('customer.measurements.index', ['groups' => $measurements]);
    }

    public function show(Request $request, Measurement $measurement, MeasurementService $service): View
    {
        Gate::authorize('view', $measurement);

        $unit = in_array($request->query('unit'), ['in', 'cm'], true) ? $request->query('unit') : $measurement->unit;
        $previous = $measurement->customer->measurements()->where('garment_type', $measurement->garment_type)->where('id', '<', $measurement->id)->latest('id')->first();

        return view('customer.measurements.show', [
            'measurement' => $measurement,
            'unit' => $unit,
            'previous' => $previous,
            'comparison' => $service->compare($measurement, $previous, $unit),
        ]);
    }
}
