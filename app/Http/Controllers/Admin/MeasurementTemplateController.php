<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MeasurementTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MeasurementTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.measurement-templates.index', [
            'templates' => MeasurementTemplate::query()->with('category')->withCount('fields')->orderBy('sort_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.measurement-templates.form', ['template' => new MeasurementTemplate, 'categories' => Category::query()->ordered()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data): void {
            $template = MeasurementTemplate::query()->create($data['template']);
            $this->syncFields($template, $data['fields']);
        });

        return redirect()->route('admin.measurement-templates.index')->with('success', 'Measurement template created.');
    }

    public function edit(MeasurementTemplate $template): View
    {
        return view('admin.measurement-templates.form', ['template' => $template->load('fields'), 'categories' => Category::query()->ordered()->get()]);
    }

    public function update(Request $request, MeasurementTemplate $template): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($template, $data): void {
            $template->update($data['template']);
            $this->syncFields($template, $data['fields']);
        });

        return redirect()->route('admin.measurement-templates.index')->with('success', 'Measurement template updated. Existing measurements keep their original fields.');
    }

    public function destroy(Request $request, MeasurementTemplate $template): JsonResponse|RedirectResponse
    {
        $template->delete();

        return $request->expectsJson()
            ? response()->json(['message' => 'Template deleted. Saved measurements are kept.'])
            : redirect()->route('admin.measurement-templates.index')->with('success', 'Template deleted.');
    }

    public function fields(MeasurementTemplate $template): JsonResponse
    {
        return response()->json($template->fields()->get(['label', 'key', 'hint', 'is_required']));
    }

    /**
     * @return array{template: array<string, mixed>, fields: list<array<string, mixed>>}
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*.label' => ['required', 'string', 'max:60'],
            'fields.*.hint' => ['nullable', 'string', 'max:120'],
            'fields.*.is_required' => ['nullable', 'boolean'],
        ], ['fields.required' => 'Add at least one measurement field.']);

        $keys = [];
        $fields = [];
        foreach (array_values($data['fields']) as $index => $field) {
            $key = Str::slug($field['label'], '_') ?: 'field_'.$index;
            while (in_array($key, $keys, true)) {
                $key .= '_'.$index;
            }
            $keys[] = $key;
            $fields[] = ['label' => $field['label'], 'key' => $key, 'hint' => $field['hint'] ?? null, 'is_required' => (bool) ($field['is_required'] ?? false), 'sort_order' => $index];
        }

        return [
            'template' => ['name' => $data['name'], 'category_id' => $data['category_id'] ?? null, 'description' => $data['description'] ?? null, 'sort_order' => $data['sort_order'] ?? 0, 'is_active' => $request->boolean('is_active', true)],
            'fields' => $fields,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $fields
     */
    protected function syncFields(MeasurementTemplate $template, array $fields): void
    {
        $template->fields()->delete();
        $template->fields()->createMany($fields);
    }
}
