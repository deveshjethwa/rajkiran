<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Picks one of the bundled garment illustrations (public/images/art, WebP renders of the SVG masters) to show
 * wherever a photo has not been uploaded yet.
 */
class GarmentArt
{
    /**
     * Keywords checked in order, so "Bridal Lehenga" resolves to bridal, not lehenga.
     *
     * @var array<string, list<string>>
     */
    private const KEYWORDS = [
        'bridal' => ['bridal', 'bride', 'wedding'],
        'lehenga' => ['lehenga', 'lehnga', 'ghagra', 'chaniya', 'choli'],
        'gown' => ['gown', 'anarkali', 'frock'],
        'blouse' => ['blouse'],
        'salwar-suit' => ['salwar', 'suit', 'palazzo', 'churidar', 'patiala', 'sharara', 'pant'],
        'kurti' => ['kurti', 'kurta', 'tunic'],
        'party' => ['party', 'western', 'dress', 'co-ord', 'evening'],
        'fabric' => ['fabric', 'material', 'alteration', 'repair', 'lining', 'lace'],
        'atelier' => ['custom', 'tailor', 'stitch', 'atelier', 'boutique', 'store', 'studio'],
    ];

    private const FALLBACK = 'atelier';

    /**
     * Resolve an illustration from the first hint that matches a garment keyword.
     */
    public static function name(?string ...$hints): string
    {
        foreach ($hints as $hint) {
            $hint = Str::lower((string) $hint);

            if ($hint === '') {
                continue;
            }

            foreach (self::KEYWORDS as $art => $keywords) {
                if (Str::contains($hint, $keywords)) {
                    return $art;
                }
            }
        }

        return self::FALLBACK;
    }

    public static function url(?string ...$hints): string
    {
        return asset('images/art/'.self::name(...$hints).'.webp');
    }
}
