<?php

namespace App\Support;

use App\Models\Sequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Generates gap-free, race-safe sequential numbers (orders, invoices, receipts).
 */
class SequenceGenerator
{
    public function next(string $name, string $period = 'all'): int
    {
        return DB::transaction(function () use ($name, $period): int {
            $sequence = Sequence::query()->where('name', $name)->where('period', $period)->lockForUpdate()->first();

            if (! $sequence) {
                Sequence::query()->insertOrIgnore(['name' => $name, 'period' => $period, 'value' => 0, 'created_at' => now(), 'updated_at' => now()]);
                $sequence = Sequence::query()->where('name', $name)->where('period', $period)->lockForUpdate()->firstOrFail();
            }

            $sequence->increment('value');

            return (int) $sequence->value;
        });
    }

    /**
     * Indian financial year label, e.g. "2026-27".
     */
    public static function financialYear(?\DateTimeInterface $date = null): string
    {
        $date = $date ? Carbon::instance($date) : now();
        $start = $date->month >= 4 ? $date->year : $date->year - 1;

        return $start.'-'.substr((string) ($start + 1), -2);
    }

    public function orderNumber(): string
    {
        $prefix = app(Settings::class)->get('order_prefix', 'RK-ORD');
        $year = now()->format('y');

        return sprintf('%s-%s%05d', $prefix, $year, $this->next('order', now()->format('Y')));
    }

    public function invoiceNumber(): string
    {
        $prefix = app(Settings::class)->get('invoice_prefix', 'RK-INV');
        $fy = self::financialYear();

        return sprintf('%s/%s/%04d', $prefix, $fy, $this->next('invoice', $fy));
    }

    public function receiptNumber(): string
    {
        $prefix = app(Settings::class)->get('receipt_prefix', 'RK-RCP');

        return sprintf('%s-%s%05d', $prefix, now()->format('y'), $this->next('receipt', now()->format('Y')));
    }

    public function customerCode(): string
    {
        $prefix = app(Settings::class)->get('customer_prefix', 'RKC');

        return sprintf('%s%05d', $prefix, $this->next('customer'));
    }

    public function appointmentReference(): string
    {
        return sprintf('APT%s%04d', now()->format('ymd'), $this->next('appointment', now()->format('Ymd')));
    }

    public function sku(): string
    {
        return sprintf('INV%05d', $this->next('inventory'));
    }
}
