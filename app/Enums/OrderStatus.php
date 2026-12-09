<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cutting = 'cutting';
    case Stitching = 'stitching';
    case Embroidery = 'embroidery';
    case Trial = 'trial';
    case Alteration = 'alteration';
    case ReadyForDelivery = 'ready_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Cutting => 'Cutting',
            self::Stitching => 'Stitching',
            self::Embroidery => 'Embroidery',
            self::Trial => 'Trial',
            self::Alteration => 'Alteration',
            self::ReadyForDelivery => 'Ready for Delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Confirmed => 'sky',
            self::Cutting, self::Stitching, self::Embroidery => 'violet',
            self::Trial, self::Alteration => 'orange',
            self::ReadyForDelivery => 'teal',
            self::Delivered => 'emerald',
            self::Cancelled => 'rose',
        };
    }

    /**
     * Approximate progress percentage shown on the order tracker.
     */
    public function progress(): int
    {
        return match ($this) {
            self::Pending => 5,
            self::Confirmed => 15,
            self::Cutting => 30,
            self::Stitching => 50,
            self::Embroidery => 60,
            self::Trial => 75,
            self::Alteration => 85,
            self::ReadyForDelivery => 95,
            self::Delivered => 100,
            self::Cancelled => 0,
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /**
     * Statuses that represent work in progress on the shop floor.
     *
     * @return list<self>
     */
    public static function inProgress(): array
    {
        return [self::Cutting, self::Stitching, self::Embroidery, self::Trial, self::Alteration];
    }

    /**
     * Ordered steps shown in the customer tracking timeline.
     *
     * @return list<self>
     */
    public static function trackingSteps(): array
    {
        return [self::Pending, self::Confirmed, self::Cutting, self::Stitching, self::Trial, self::ReadyForDelivery, self::Delivered];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
