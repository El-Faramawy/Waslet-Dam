<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BloodBankSeeder extends Seeder
{
    public function run(): void
    {
        $cityIds = DB::table('cities')->pluck('id', 'name');
        $products = DB::table('blood_products')->get();
        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $timestamp = now();

        $banks = [
            [
                'code' => 'kasr',
                'name' => 'بنك الدم - مستشفى القصر العيني',
                'hospital_name' => 'مستشفيات جامعة القاهرة',
                'city' => 'القاهرة',
                'address' => 'شارع القصر العيني، المنيل، القاهرة',
                'phone' => '0223646394',
                'phone_alt' => '16444',
                'hours' => '24 ساعة',
                'email' => 'kasr@wasletdam.eg',
                'lat' => 30.031900,
                'lng' => 31.227900,
                'coverage_mode' => 'gov',
                'radius_km' => 100,
                'cover_cities' => ['القاهرة', 'الجيزة'],
                'terms_text' => 'يلزم إحضار أصل البطاقة الشخصية وجواب تحويل رسمي مختوم من المستشفى المعالج.',
            ],
            [
                'code' => 'ain_shams',
                'name' => 'بنك الدم - مستشفى الدمرداش',
                'hospital_name' => 'مستشفيات جامعة عين شمس',
                'city' => 'القاهرة',
                'address' => 'شارع رمسيس، العباسية، القاهرة',
                'phone' => '0224821810',
                'phone_alt' => '01099887766',
                'hours' => '24 ساعة',
                'email' => 'demerdash@wasletdam.eg',
                'lat' => 30.074800,
                'lng' => 31.277500,
                'coverage_mode' => 'radius',
                'radius_km' => 100,
                'cover_cities' => ['القاهرة'],
                'terms_text' => 'الحضور قبل انتهاء مدة الحجز بساعتين مع صورة البطاقة الشخصية والتقرير الطبي.',
            ],
            [
                'code' => 'alex_main',
                'name' => 'المركز الإقليمي لنقل الدم - الإسكندرية',
                'hospital_name' => 'المركز الإقليمي لنقل الدم',
                'city' => 'الإسكندرية',
                'address' => 'كوم الدكة، وسط الإسكندرية',
                'phone' => '034865120',
                'phone_alt' => '01222334455',
                'hours' => '24 ساعة',
                'email' => 'alex@wasletdam.eg',
                'lat' => 31.196500,
                'lng' => 29.908300,
                'coverage_mode' => 'gov',
                'radius_km' => 80,
                'cover_cities' => ['الإسكندرية', 'البحيرة'],
                'terms_text' => 'يشترط استيفاء فحص التبرع للمتبرعين البدلاء وتقديم جواب المستشفى.',
            ],
        ];

        $demoStockMatrix = [
            'A+' => 18, 'A-' => 4, 'B+' => 14, 'B-' => 3,
            'AB+' => 9, 'AB-' => 1, 'O+' => 22, 'O-' => 2,
        ];

        foreach ($banks as $bankIndex => $bankData) {
            $cityId = $cityIds[$bankData['city']] ?? null;

            DB::table('blood_banks')->updateOrInsert(
                ['code' => $bankData['code']],
                [
                    'name' => $bankData['name'],
                    'hospital_name' => $bankData['hospital_name'],
                    'city_id' => $cityId,
                    'address' => $bankData['address'],
                    'phone' => $bankData['phone'],
                    'phone_alt' => $bankData['phone_alt'],
                    'hours' => $bankData['hours'],
                    'email' => $bankData['email'],
                    'password' => Hash::make('123456'),
                    'lat' => $bankData['lat'],
                    'lng' => $bankData['lng'],
                    'coverage_mode' => $bankData['coverage_mode'],
                    'radius_km' => $bankData['radius_km'],
                    'terms_text' => $bankData['terms_text'],
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]
            );

            $bankId = (int) DB::table('blood_banks')->where('code', $bankData['code'])->value('id');

            // Coverage cities pivot
            foreach ($bankData['cover_cities'] as $coverCityName) {
                $coverCityId = $cityIds[$coverCityName] ?? null;
                if ($coverCityId) {
                    DB::table('blood_bank_city')->updateOrInsert(
                        ['blood_bank_id' => $bankId, 'city_id' => $coverCityId],
                        ['blood_bank_id' => $bankId, 'city_id' => $coverCityId]
                    );
                }
            }

            // Default term preset
            $existingPreset = DB::table('bank_term_presets')
                ->where('blood_bank_id', $bankId)
                ->where('name', 'فصيلة نادرة — متبرع نفس الفصيلة')
                ->first();

            if (! $existingPreset) {
                DB::table('bank_term_presets')->insert([
                    'blood_bank_id' => $bankId,
                    'name' => 'فصيلة نادرة — متبرع نفس الفصيلة',
                    'text' => 'يشترط إحضار متبرع من نفس الفصيلة السالبة أو سداد رسوم التوفير الكاملة.',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }

            // Stocks, pricing tiers, and rare-type prices for all 7 products
            foreach ($products as $product) {
                foreach ($bloodTypes as $bloodType) {
                    $qty = max(0, ($demoStockMatrix[$bloodType] ?? 5) - ($bankIndex * 2));
                    if ($product->code !== 'blood') {
                        $qty = max(1, (int) round($qty * 0.6));
                    }

                    DB::table('blood_stocks')->updateOrInsert(
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'blood_type' => $bloodType,
                        ],
                        [
                            'quantity' => $qty,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]
                    );

                    $rareExtra = str_ends_with($bloodType, '-') ? 150 : 0;
                    DB::table('bank_type_prices')->updateOrInsert(
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'blood_type' => $bloodType,
                        ],
                        [
                            'price' => (int) $product->base_price + $rareExtra,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ]
                    );
                }

                // Seed 2 default pricing tiers per product if not already created
                $tierCount = DB::table('bank_pricing_tiers')
                    ->where('blood_bank_id', $bankId)
                    ->where('blood_product_id', $product->id)
                    ->count();

                if ($tierCount === 0) {
                    DB::table('bank_pricing_tiers')->insert([
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'title' => 'بدون متبرعين (سداد كامل)',
                            'badge' => 'أسرع خيار',
                            'price_per_bag' => (int) $product->base_price + 250,
                            'donors_per_bag' => 0,
                            'donor_scope' => 'none',
                            'sort_order' => 1,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'title' => 'متبرع واحد بديل + رسوم مخفضة',
                            'badge' => 'الأكثر اختياراً',
                            'price_per_bag' => (int) $product->base_price,
                            'donors_per_bag' => 1,
                            'donor_scope' => 'any',
                            'sort_order' => 2,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                    ]);
                }
            }
        }
    }
}
