<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MeasurementRequest;
use App\Models\Customer;
use App\Models\Measurement;
use App\Models\MeasurementTemplate;
use App\Services\MeasurementService;
use App\Support\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MeasurementController extends Controller
{
    public function index(Request $request): View
    {
        $measurements = Measurement::query()
            ->with(['customer', 'takenBy'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->search($request->string('q')->toString())))
            ->when($request->filled('garment'), fn ($q) => $q->where('garment_type', $request->string('garment')))
            ->latest('measured_on')->latest('id')
            ->paginate(20)->withQueryString();

        return view('admin.measurements.index', [
            'measurements' => $measurements,
            'garments' => Measurement::query()->distinct()->orderBy('garment_type')->pluck('garment_type'),
        ]);
    }

    public function create(Request $request, Customer $customer): View
    {
        $previous = $request->filled('from')
            ? $customer->measurements()->findOrFail($request->integer('from'))
            : null;

        return view('admin.measurements.create', [
            'customer' => $customer,
            'templates' => MeasurementTemplate::query()->active()->with('fields')->orderBy('sort_order')->get(),
            'previous' => $previous,
        ]);
    }

    public function store(MeasurementRequest $request, Customer $customer, MeasurementService $service): RedirectResponse|JsonResponse
    {
        $measurement = $service->create($customer, $request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Measurement saved.', 'measurement' => ['id' => $measurement->id, 'title' => $measurement->title]]);
        }

        return redirect()->to($request->input('redirect_to') ?: route('admin.measurements.show', $measurement))->with('success', 'Measurement saved to history.');
    }

    public function show(Request $request, Measurement $measurement, MeasurementService $service): View
    {
        $measurement->load(['customer', 'takenBy', 'previous']);
        $unit = in_array($request->query('unit'), ['in', 'cm'], true) ? $request->query('unit') : $measurement->unit;

        $compareWith = $request->filled('compare')
            ? $measurement->customer->measurements()->find($request->integer('compare'))
            : ($measurement->previous ?? $measurement->customer->measurements()
                ->where('garment_type', $measurement->garment_type)
                ->where('id', '<', $measurement->id)->latest('id')->first());

        return view('admin.measurements.show', [
            'measurement' => $measurement,
            'unit' => $unit,
            'compareWith' => $compareWith,
            'comparison' => $service->compare($measurement, $compareWith, $unit),
            'history' => $measurement->customer->measurements()->where('garment_type', $measurement->garment_type)->latest('measured_on')->latest('id')->get(),
        ]);
    }

    public function pdf(Request $request, Measurement $measurement): Response
    {
        return Pdf::measurement($measurement, $request->query('unit'), $request->boolean('download'));
    }

    public function destroy(Request $request, Measurement $measurement): RedirectResponse|JsonResponse
    {
        if (! Gate::allows('delete', $measurement)) {
            $message = 'This measurement is used in an order or you do not have permission to delete it.';

            return $request->expectsJson() ? response()->json(['message' => $message], 403) : back()->with('error', $message);
        }

        $customer = $measurement->customer;
        $measurement->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Measurement deleted.', 'redirect' => route('admin.customers.show', $customer).'#measurements'])
            : redirect()->route('admin.customers.show', $customer)->with('success', 'Measurement deleted.');
    }
}
