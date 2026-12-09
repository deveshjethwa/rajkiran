<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Design;
use App\Models\InventoryItem;
use App\Models\MeasurementTemplate;
use App\Models\Offer;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\WhatsAppTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * AJAX on/off switches used across admin tables.
 */
class ToggleController extends Controller
{
    /**
     * type => [model, permission, allowed attributes]
     *
     * @var array<string, array{0: class-string, 1: Permission|string, 2: list<string>}>
     */
    protected const MAP = [
        'categories' => [Category::class, Permission::Catalog, ['is_active', 'show_in_menu']],
        'services' => [Service::class, Permission::Catalog, ['is_active', 'is_featured']],
        'designs' => [Design::class, Permission::Catalog, ['is_active', 'is_featured']],
        'banners' => [Banner::class, Permission::Content, ['is_active']],
        'testimonials' => [Testimonial::class, Permission::Content, ['is_active']],
        'offers' => [Offer::class, Permission::Content, ['is_active']],
        'inventory' => [InventoryItem::class, Permission::Inventory, ['is_active']],
        'measurement-templates' => [MeasurementTemplate::class, 'admin', ['is_active']],
        'whatsapp-templates' => [WhatsAppTemplate::class, 'admin', ['is_active']],
    ];

    public function __invoke(Request $request, string $type, int $id): JsonResponse
    {
        abort_unless(isset(self::MAP[$type]), 404);

        [$model, $permission, $attributes] = self::MAP[$type];

        abort_unless($permission === 'admin' ? $request->user()->isAdmin() : $request->user()->hasPermission($permission), 403);

        $data = $request->validate(['field' => ['required', 'string', 'in:'.implode(',', $attributes)]]);

        $record = $model::query()->findOrFail($id);
        $record->update([$data['field'] => ! $record->{$data['field']}]);

        return response()->json([
            'value' => (bool) $record->{$data['field']},
            'message' => 'Updated successfully.',
        ]);
    }
}
