<?php

namespace App\Enums;

enum TaxType: string
{
    case None = 'none';
    case IntraState = 'intra_state';
    case InterState = 'inter_state';

    public function label(): string
    {
        return match ($this) {
            self::None => 'No GST',
            self::IntraState => 'Intra-state (CGST + SGST)',
            self::InterState => 'Inter-state (IGST)',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
