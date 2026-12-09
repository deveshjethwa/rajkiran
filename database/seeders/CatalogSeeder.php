<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Blouse', 'Designer & bridal blouses with perfect fitting'],
            ['Gown', 'Elegant gowns for receptions and parties'],
            ['Lehenga', 'Lehengas crafted for weddings and festivities'],
            ['Kurti', 'Everyday and festive kurtis tailored to you'],
            ['Salwar Suit', 'Classic & contemporary salwar suits'],
            ['Bridal Wear', 'Heirloom bridal couture for your big day'],
            ['Party Wear', 'Statement outfits for every celebration'],
        ];

        foreach ($categories as $index => [$name, $tagline]) {
            Category::query()->firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'tagline' => $tagline,
                'sort_order' => $index,
                'is_active' => true,
                'show_in_menu' => true,
            ]);
        }

        $bySlug = Category::query()->pluck('id', 'slug');

        $services = [
            ['Blouse Stitching', 'blouse', 'scissors', 800, 5, true, 'Simple, padded, princess-cut and designer blouses stitched to your measurements with neat finishing.'],
            ['Designer Blouse', 'blouse', 'sparkles', 1800, 7, true, 'Back designs, sleeves patterns, latkans, piping and hand work for a statement look.'],
            ['Gown Stitching', 'gown', 'crown', 2500, 10, true, 'Floor-length, anarkali and indo-western gowns with flawless fall and fit.'],
            ['Lehenga Stitching', 'lehenga', 'gem', 3500, 12, true, 'Kalidar, A-line and mermaid lehengas with can-can, lining and blouse.'],
            ['Kurti Stitching', 'kurti', 'shirt', 450, 4, false, 'Straight, A-line, anarkali and high-low kurtis for daily and festive wear.'],
            ['Salwar Suit Stitching', 'salwar-suit', 'layers', 900, 5, true, 'Punjabi, patiala, palazzo and churidar suits stitched with a comfortable fit.'],
            ['Bridal Wear', 'bridal-wear', 'heart', 6500, 20, true, 'Complete bridal outfits — blouse, lehenga and dupatta finishing — with multiple trials.'],
            ['Party Wear', 'party-wear', 'star', 2000, 8, false, 'Indo-western, co-ord sets and party dresses tailored for your celebrations.'],
            ['Alteration', null, 'ruler', 150, 2, true, 'Fitting changes, length adjustments, zip and hook replacement and repairs.'],
            ['Custom Tailoring', null, 'pen-tool', 1000, 7, false, 'Bring your own design or reference — we will create it to your measurements.'],
        ];

        foreach ($services as $index => [$name, $categorySlug, $icon, $price, $days, $featured, $description]) {
            Service::query()->firstOrCreate(['slug' => Str::slug($name)], [
                'category_id' => $categorySlug ? $bySlug[$categorySlug] ?? null : null,
                'name' => $name,
                'short_description' => $description,
                'description' => $description,
                'base_price' => $price,
                'price_label' => 'Starting at',
                'estimated_days' => $days,
                'icon' => $icon,
                'is_featured' => $featured,
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }
}
