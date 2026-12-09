<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the business configuration needed for a fresh installation.
     * No demo customers, orders or reviews are created.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CatalogSeeder::class,
            MeasurementTemplateSeeder::class,
            PageSeeder::class,
            WhatsAppTemplateSeeder::class,
        ]);
    }
}
