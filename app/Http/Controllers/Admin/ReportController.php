<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Support\Pdf;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    public function index(Request $request): View
    {
        $type = array_key_exists($request->string('type')->toString(), ReportService::TYPES) ? $request->string('type')->toString() : 'daily-sales';
        $filters = $this->filters($request);

        return view('admin.reports.index', [
            'type' => $type,
            'types' => ReportService::TYPES,
            'filters' => $filters,
            'report' => $this->reports->build($type, $filters),
            'statuses' => OrderStatus::options(),
        ]);
    }

    public function export(Request $request, string $type, string $format): Response|BinaryFileResponse
    {
        abort_unless(array_key_exists($type, ReportService::TYPES), 404);

        $report = $this->reports->build($type, $this->filters($request));
        $filename = Str::slug($report['title'].' '.now()->format('Y-m-d'));

        if ($format === 'pdf') {
            return Pdf::report(['report' => $report, 'settings' => app(Settings::class)], $filename);
        }

        $path = storage_path('app/private/'.$filename.'-'.Str::random(6).'.xlsx');
        @mkdir(dirname($path), 0755, true);

        $writer = new Writer;
        $writer->openToFile($path);
        $bold = (new Style)->withFontBold(true);

        $writer->addRow(Row::fromValuesWithStyle([app(Settings::class)->shopName().' - '.$report['title']], $bold));
        $writer->addRow(Row::fromValues([$report['subtitle']]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(array_values($report['columns']), $bold));

        foreach ($report['rows'] as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($key) => $row[$key] ?? '', array_keys($report['columns']))));
        }

        $writer->addRow(Row::fromValuesWithStyle(array_map(fn ($key) => $report['totals'][$key] ?? '', array_keys($report['columns'])), $bold));
        $writer->close();

        return response()->download($path, $filename.'.xlsx')->deleteFileAfterSend();
    }

    /**
     * @return array{from: string, to: string, year: int, search: string|null, status: string|null}
     */
    protected function filters(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        return [
            'from' => $request->date('from')?->toDateString() ?? now()->startOfMonth()->toDateString(),
            'to' => $request->date('to')?->toDateString() ?? today()->toDateString(),
            'year' => $request->integer('year') ?: now()->year,
            'search' => $request->string('q')->trim()->toString() ?: null,
            'status' => OrderStatus::tryFrom($request->string('status')->toString())?->value,
        ];
    }
}
