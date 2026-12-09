<?php

namespace App\Enums;

enum InventoryCategory: string
{
    case Fabric = 'fabric';
    case Thread = 'thread';
    case Button = 'button';
    case Zipper = 'zipper';
    case Lace = 'lace';
    case Lining = 'lining';
    case Embroidery = 'embroidery';
    case Accessory = 'accessory';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Fabric => 'Fabrics',
            self::Thread => 'Threads',
            self::Button => 'Buttons',
            self::Zipper => 'Zippers',
            self::Lace => 'Lace',
            self::Lining => 'Lining',
            self::Embroidery => 'Embroidery Materials',
            self::Accessory => 'Tailoring Accessories',
            self::Other => 'Other',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
