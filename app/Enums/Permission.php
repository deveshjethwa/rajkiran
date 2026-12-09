<?php

namespace App\Enums;

/**
 * Module permissions that an admin can grant to staff members.
 * Super admins and admins implicitly hold every permission.
 */
enum Permission: string
{
    case Customers = 'customers';
    case Measurements = 'measurements';
    case Orders = 'orders';
    case Payments = 'payments';
    case Appointments = 'appointments';
    case Catalog = 'catalog';
    case Enquiries = 'enquiries';
    case Inventory = 'inventory';
    case Reports = 'reports';
    case Content = 'content';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Customers => 'Customers',
            self::Measurements => 'Measurements',
            self::Orders => 'Orders (all orders)',
            self::Payments => 'Billing & Payments',
            self::Appointments => 'Appointments',
            self::Catalog => 'Services, Categories & Designs',
            self::Enquiries => 'Enquiries',
            self::Inventory => 'Inventory',
            self::Reports => 'Reports',
            self::Content => 'Website Content',
            self::WhatsApp => 'WhatsApp Messages',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->label()])->all();
    }
}
