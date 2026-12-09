<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InventoryCategory;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\InventoryService;
use App\Support\SequenceGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(protected InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $items = InventoryItem::query()->with('supplier')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('sku', 'like', '%'.$request->string('q').'%')->orWhere('color', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->boolean('low'), fn ($q) => $q->lowStock())
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.inventory.index', [
            'items' => $items,
            'categories' => InventoryCategory::options(),
            'lowCount' => InventoryItem::query()->where('is_active', true)->lowStock()->count(),
            'stockValue' => (float) InventoryItem::query()->selectRaw('sum(quantity * purchase_price) as value')->value('value'),
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.form', ['item' => new InventoryItem(['is_active' => true, 'unit' => 'pcs']), 'categories' => InventoryCategory::options(), 'suppliers' => Supplier::query()->orderBy('name')->get()]);
    }

    public function store(Request $request, SequenceGenerator $sequences): RedirectResponse
    {
        $data = $this->validated($request);
        $opening = (float) $request->input('opening_quantity', 0);

        $item = DB::transaction(function () use ($data, $sequences, $opening, $request): InventoryItem {
            $item = InventoryItem::query()->create([...$data, 'sku' => $data['sku'] ?: $sequences->sku(), 'quantity' => 0]);

            if ($opening > 0) {
                $this->inventory->move($item, ['type' => 'in', 'quantity' => $opening, 'unit_price' => $data['purchase_price'], 'supplier_id' => $data['supplier_id'], 'reference' => 'Opening stock'], $request->user());
            }

            return $item;
        });

        return redirect()->route('admin.inventory.show', $item)->with('success', 'Inventory item created.');
    }

    public function show(InventoryItem $item): View
    {
        return view('admin.inventory.show', [
            'item' => $item->load('supplier'),
            'movements' => $item->movements()->with(['user', 'supplier', 'order'])->paginate(20),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(InventoryItem $item): View
    {
        return view('admin.inventory.form', ['item' => $item, 'categories' => InventoryCategory::options(), 'suppliers' => Supplier::query()->orderBy('name')->get()]);
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $this->validated($request, $item);
        $item->update([...$data, 'sku' => $data['sku'] ?: $item->sku]);
        $this->inventory->checkLowStock($item->refresh());

        return redirect()->route('admin.inventory.show', $item)->with('success', 'Item updated.');
    }

    public function destroy(Request $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        $item->delete();

        return $this->done($request, 'Item deleted with its stock history.', route('admin.inventory.index'));
    }

    public function movement(Request $request, InventoryItem $item): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(StockMovementType::class)],
            'quantity' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'order_id' => ['nullable', 'exists:orders,id'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $movement = $this->inventory->move($item, $data, $request->user());

        return $this->done($request, $movement->type->label().' saved. New balance: '.$movement->balance_after.' '.$item->unit.'.', reload: true);
    }

    public function history(Request $request): View
    {
        $movements = StockMovement::query()->with(['item', 'user', 'supplier'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date('to')))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.inventory.history', ['movements' => $movements]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?InventoryItem $item = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('inventory_items', 'sku')->ignore($item)],
            'category' => ['required', Rule::enum(InventoryCategory::class)],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'unit' => ['required', 'string', 'max:20'],
            'color' => ['nullable', 'string', 'max:60'],
            'min_quantity' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'location' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'opening_quantity' => ['nullable', 'numeric', 'min:0'],
        ]);

        return collect($data)->except('opening_quantity')->all() + ['is_active' => $request->boolean('is_active'), 'sku' => $request->input('sku')];
    }
}
