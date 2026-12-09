<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MeasurementTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MeasurementTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'Blouse' => ['blouse', ['Shoulder', 'Bust', 'Upper Bust', 'Under Bust', 'Waist', 'Blouse Length', 'Front Neck Depth', 'Back Neck Depth', 'Neck Width', 'Armhole', 'Sleeve Length', 'Sleeve Round', 'Elbow Round', 'Apex Point', 'Shoulder to Apex']],
            'Gown' => ['gown', ['Shoulder', 'Bust', 'Waist', 'Hip', 'Full Length', 'Waist Length', 'Front Neck Depth', 'Back Neck Depth', 'Armhole', 'Sleeve Length', 'Sleeve Round', 'Flare']],
            'Lehenga' => ['lehenga', ['Waist', 'Hip', 'Lehenga Length', 'Flare', 'Waist to Knee']],
            'Kurti' => ['kurti', ['Shoulder', 'Bust', 'Waist', 'Hip', 'Kurti Length', 'Front Neck Depth', 'Back Neck Depth', 'Armhole', 'Sleeve Length', 'Sleeve Round', 'Slit Length']],
            'Salwar Suit' => ['salwar-suit', ['Shoulder', 'Bust', 'Waist', 'Hip', 'Kameez Length', 'Front Neck Depth', 'Back Neck Depth', 'Armhole', 'Sleeve Length', 'Sleeve Round', 'Salwar Length', 'Thigh', 'Knee', 'Bottom']],
            'Pant / Palazzo' => [null, ['Waist', 'Hip', 'Pant Length', 'Thigh', 'Knee', 'Calf', 'Bottom', 'Crotch Depth']],
        ];

        $categories = Category::query()->pluck('id', 'slug');
        $index = 0;

        foreach ($templates as $name => [$categorySlug, $fields]) {
            $template = MeasurementTemplate::query()->firstOrCreate(['name' => $name], [
                'category_id' => $categorySlug ? $categories[$categorySlug] ?? null : null,
                'sort_order' => $index++,
                'is_active' => true,
            ]);

            if ($template->fields()->exists()) {
                continue;
            }

            foreach ($fields as $order => $label) {
                $template->fields()->create(['label' => $label, 'key' => Str::slug($label, '_'), 'sort_order' => $order]);
            }
        }
    }
}
