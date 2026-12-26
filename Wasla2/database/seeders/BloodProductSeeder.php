<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BloodProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['code' => 'blood', 'label' => 'دم كامل', 'short_label' => 'دم', 'en_label' => 'Whole Blood', 'unit' => 'كيس', 'icon' => 'bi-droplet-fill', 'base_price' => 450, 'sort_order' => 1],
            ['code' => 'plasma', 'label' => 'بلازما طازجة مجمدة', 'short_label' => 'بلازما', 'en_label' => 'Plasma (FFP)', 'unit' => 'كيس', 'icon' => 'bi-moisture', 'base_price' => 300, 'sort_order' => 2],
            ['code' => 'cryo', 'label' => 'كرايو (Cryoprecipitate)', 'short_label' => 'كرايو', 'en_label' => 'Cryoprecipitate', 'unit' => 'كيس', 'icon' => 'bi-snow', 'base_price' => 350, 'sort_order' => 3],
            ['code' => 'plt_sd6', 'label' => 'صفائح متبرع واحد 6 وحدات', 'short_label' => 'صفائح 6', 'en_label' => 'Platelets Single Donor 6U', 'unit' => 'وحدة', 'icon' => 'bi-disc-fill', 'base_price' => 1200, 'sort_order' => 4],
            ['code' => 'plt_sd12', 'label' => 'صفائح متبرع واحد 12 وحدة', 'short_label' => 'صفائح 12', 'en_label' => 'Platelets Single Donor 12U', 'unit' => 'وحدة', 'icon' => 'bi-disc-fill', 'base_price' => 2200, 'sort_order' => 5],
            ['code' => 'plt_sd24', 'label' => 'صفائح متبرع واحد 24 وحدة', 'short_label' => 'صفائح 24', 'en_label' => 'Platelets Single Donor 24U', 'unit' => 'وحدة', 'icon' => 'bi-disc-fill', 'base_price' => 4000, 'sort_order' => 6],
            ['code' => 'plt_md', 'label' => 'صفائح متعددة المتبرعين', 'short_label' => 'صفائح متعددة', 'en_label' => 'Platelets Multi Donor', 'unit' => 'وحدة', 'icon' => 'bi-layers-fill', 'base_price' => 900, 'sort_order' => 7],
        ];

        $timestamp = now();
        foreach ($products as $product) {
            DB::table('blood_products')->updateOrInsert(
                ['code' => $product['code']],
                array_merge($product, [
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])
            );
        }
    }
}
