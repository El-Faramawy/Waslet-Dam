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
        $defaultPassword = Hash::make('123456');

        $seedFactors = [
            'blood' => 1.0,
            'plasma' => 0.45,
            'cryo' => 0.35,
            'plt_sd6' => 0.3,
            'plt_sd12' => 0.2,
            'plt_sd24' => 0.12,
            'plt_md' => 0.5,
        ];

        $tierPresets = [
            'plasma' => [1400, 450, 2, 1],
            'cryo' => [1600, 600, 2, 1],
            'plt_sd6' => [3600, 1800, 2, 1],
            'plt_sd12' => [5800, 3200, 2, 1],
            'plt_sd24' => [9500, 5800, 2, 1],
            'plt_md' => [2200, 900, 2, 1],
        ];

        // Exact 14 blood banks matching public/Site/assets/js/core/data.js (SEED)
        $banks = [
            ['code' => 'kasr',
                'name' => 'بنك الدم - مستشفى القصر العيني',
                'kind' => 'hospital',
                'city' => 'القاهرة',
                'address' => 'شارع القصر العيني، المنيل',
                'lat' => 30.0310,
                'lng' => 31.2290,
                'phone' => '0223654060',
                'hours' => 'على مدار 24 ساعة',
                'verified' => true,
                'blood_price' => 350,
                'plasma_price' => 450,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['القاهرة', 'الجيزة'],
                'radius' => 50,
                'blood' => [14, 3, 9, 0, 4, 1, 18, 2],
                'plasma' => [6, 0, 4, 1, 2, 0, 7, 0]],
            ['code' => 'nbts',
                'name' => 'المركز القومي لخدمات نقل الدم',
                'kind' => 'center',
                'city' => 'الجيزة',
                'address' => 'العجوزة، شارع النيل',
                'lat' => 30.0590,
                'lng' => 31.2080,
                'phone' => '0233021666',
                'hours' => '8 ص - 10 م',
                'verified' => true,
                'blood_price' => 300,
                'plasma_price' => 400,
                'tiers' => [4500, 800, 4, 2],
                'mode' => 'gov',
                'cov' => ['الجيزة', 'القاهرة', 'القليوبية'],
                'radius' => 50,
                'blood' => [22, 6, 17, 4, 8, 2, 30, 5],
                'plasma' => [10, 2, 8, 1, 3, 1, 12, 2]],
            ['code' => 'demerdash',
                'name' => 'بنك دم مستشفى الدمرداش الجامعي',
                'kind' => 'hospital',
                'city' => 'القاهرة',
                'address' => 'العباسية، شارع رمسيس',
                'lat' => 30.0770,
                'lng' => 31.2760,
                'phone' => '0226831660',
                'hours' => 'على مدار 24 ساعة',
                'verified' => true,
                'blood_price' => 320,
                'plasma_price' => 420,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['القاهرة'],
                'radius' => 50,
                'blood' => [5, 0, 7, 1, 0, 0, 9, 1],
                'plasma' => [3, 0, 2, 0, 1, 0, 4, 0]],
            ['code' => 'redcrescent',
                'name' => 'بنك دم الهلال الأحمر المصري',
                'kind' => 'bank',
                'city' => 'القاهرة',
                'address' => 'شارع رمسيس، وسط البلد',
                'lat' => 30.0560,
                'lng' => 31.2400,
                'phone' => '0225750558',
                'hours' => '9 ص - 9 م',
                'verified' => true,
                'blood_price' => 280,
                'plasma_price' => 380,
                'tiers' => [4000, 750, 3, 2],
                'mode' => 'radius',
                'cov' => ['القاهرة'],
                'radius' => 100,
                'blood' => [11, 2, 6, 2, 3, 1, 15, 3],
                'plasma' => [5, 1, 3, 0, 2, 0, 6, 1]],
            ['code' => 'maadi',
                'name' => 'بنك الدم - مستشفى المعادي',
                'kind' => 'hospital',
                'city' => 'القاهرة',
                'address' => 'كورنيش المعادي',
                'lat' => 29.9600,
                'lng' => 31.2569,
                'phone' => '0225252111',
                'hours' => 'على مدار 24 ساعة',
                'verified' => false,
                'blood_price' => 450,
                'plasma_price' => 600,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'radius',
                'cov' => ['القاهرة'],
                'radius' => 30,
                'blood' => [4, 1, 2, 0, 1, 0, 6, 0],
                'plasma' => [2, 0, 1, 0, 0, 0, 3, 0]],
            ['code' => 'zayed',
                'name' => 'بنك دم مستشفى الشيخ زايد التخصصي',
                'kind' => 'hospital',
                'city' => 'الجيزة',
                'address' => 'الحي الأول، الشيخ زايد',
                'lat' => 30.0200,
                'lng' => 30.9800,
                'phone' => '0238500111',
                'hours' => 'على مدار 24 ساعة',
                'verified' => true,
                'blood_price' => 400,
                'plasma_price' => 520,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'radius',
                'cov' => ['الجيزة'],
                'radius' => 40,
                'blood' => [8, 2, 5, 1, 2, 1, 10, 1],
                'plasma' => [4, 1, 2, 0, 1, 0, 5, 0]],
            ['code' => 'alex',
                'name' => 'بنك الدم الإقليمي بالإسكندرية',
                'kind' => 'center',
                'city' => 'الإسكندرية',
                'address' => 'سموحة، طريق 14 مايو',
                'lat' => 31.2001,
                'lng' => 29.9187,
                'phone' => '034282505',
                'hours' => '8 ص - 11 م',
                'verified' => true,
                'blood_price' => 300,
                'plasma_price' => 400,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['الإسكندرية', 'البحيرة'],
                'radius' => 50,
                'blood' => [19, 4, 12, 2, 6, 1, 24, 4],
                'plasma' => [8, 1, 5, 1, 2, 0, 9, 1]],
            ['code' => 'mansoura',
                'name' => 'بنك دم مستشفى المنصورة الجامعي',
                'kind' => 'hospital',
                'city' => 'الدقهلية',
                'address' => 'شارع جيهان، المنصورة',
                'lat' => 31.0409,
                'lng' => 31.3785,
                'phone' => '0502267000',
                'hours' => 'على مدار 24 ساعة',
                'verified' => true,
                'blood_price' => 300,
                'plasma_price' => 400,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['الدقهلية'],
                'radius' => 50,
                'blood' => [12, 1, 8, 0, 3, 0, 16, 2],
                'plasma' => [5, 0, 3, 0, 1, 0, 6, 1]],
            ['code' => 'tanta',
                'name' => 'بنك دم مستشفى طنطا الجامعي',
                'kind' => 'hospital',
                'city' => 'الغربية',
                'address' => 'شارع الجيش، طنطا',
                'lat' => 30.7865,
                'lng' => 31.0004,
                'phone' => '0403331577',
                'hours' => 'على مدار 24 ساعة',
                'verified' => true,
                'blood_price' => 300,
                'plasma_price' => 400,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['الغربية'],
                'radius' => 50,
                'blood' => [7, 0, 4, 1, 2, 0, 9, 0],
                'plasma' => [2, 0, 2, 0, 0, 0, 3, 0]],
            ['code' => 'zagazig',
                'name' => 'بنك دم مستشفى الزقازيق الجامعي',
                'kind' => 'hospital',
                'city' => 'الشرقية',
                'address' => 'حي الزهور، الزقازيق',
                'lat' => 30.5877,
                'lng' => 31.5020,
                'phone' => '0552309000',
                'hours' => 'على مدار 24 ساعة',
                'verified' => false,
                'blood_price' => 280,
                'plasma_price' => 380,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['الشرقية'],
                'radius' => 50,
                'blood' => [9, 2, 6, 0, 2, 0, 11, 1],
                'plasma' => [3, 0, 2, 0, 1, 0, 4, 0]],
            ['code' => 'benha',
                'name' => 'بنك دم مستشفى بنها التعليمي',
                'kind' => 'hospital',
                'city' => 'القليوبية',
                'address' => 'شارع فريد ندا، بنها',
                'lat' => 30.4660,
                'lng' => 31.1858,
                'phone' => '0133227000',
                'hours' => '8 ص - 8 م',
                'verified' => false,
                'blood_price' => 260,
                'plasma_price' => 360,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['القليوبية'],
                'radius' => 50,
                'blood' => [6, 1, 3, 0, 1, 0, 7, 0],
                'plasma' => [2, 0, 1, 0, 0, 0, 2, 0]],
            ['code' => 'suez',
                'name' => 'بنك دم مستشفى السويس العام',
                'kind' => 'hospital',
                'city' => 'السويس',
                'address' => 'حي الأربعين، السويس',
                'lat' => 29.9668,
                'lng' => 32.5498,
                'phone' => '0623333000',
                'hours' => 'على مدار 24 ساعة',
                'verified' => true,
                'blood_price' => 300,
                'plasma_price' => 400,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['السويس'],
                'radius' => 50,
                'blood' => [5, 1, 4, 1, 1, 0, 8, 1],
                'plasma' => [2, 0, 2, 0, 1, 0, 3, 0]],
            ['code' => 'assiut',
                'name' => 'بنك الدم الإقليمي بأسيوط',
                'kind' => 'center',
                'city' => 'أسيوط',
                'address' => 'شارع الجمهورية، أسيوط',
                'lat' => 27.1783,
                'lng' => 31.1859,
                'phone' => '0882333200',
                'hours' => '8 ص - 10 م',
                'verified' => true,
                'blood_price' => 250,
                'plasma_price' => 350,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'radius',
                'cov' => ['أسيوط'],
                'radius' => 150,
                'blood' => [13, 3, 10, 1, 4, 1, 17, 2],
                'plasma' => [6, 1, 4, 0, 2, 0, 7, 1]],
            ['code' => 'aswan',
                'name' => 'بنك دم مستشفى أسوان الجامعي',
                'kind' => 'hospital',
                'city' => 'أسوان',
                'address' => 'كورنيش النيل، أسوان',
                'lat' => 24.0889,
                'lng' => 32.8998,
                'phone' => '0972300100',
                'hours' => 'على مدار 24 ساعة',
                'verified' => false,
                'blood_price' => 250,
                'plasma_price' => 350,
                'tiers' => [5000, 1000, 4, 2],
                'mode' => 'gov',
                'cov' => ['أسوان'],
                'radius' => 50,
                'blood' => [4, 0, 3, 0, 1, 0, 5, 1],
                'plasma' => [1, 0, 1, 0, 0, 0, 2, 0]],
        ];

        $defaultPresets = [
            [
                'name' => 'شروط الفصائل الشائعة',
                'text' => 'يشترط إحضار أصل جواب المستشفى المختوم وأصل البطاقة الشخصية للمريض أو المرافق عند الاستلام.',
            ],
            [
                'name' => 'شروط الفصائل النادرة (السالبة)',
                'text' => 'فصيلة نادرة — الأولوية للحالات الطارئة والحرجة، ويفضّل اصطحاب متبرعين من نفس الفصيلة.',
            ],
            [
                'name' => 'شروط البلازما',
                'text' => 'تُجهّز وحدات البلازما المجمدة فور حضور المرافق، ويُفضّل إحضار حافظة تبريد عند النقل لمستشفى آخر.',
            ],
            [
                'name' => 'شروط الصفائح والكرايو',
                'text' => 'صلاحية الصفائح قصيرة — يجب الاستلام خلال ساعتين من التأكيد، وتُنقل في درجة حرارة الغرفة.',
            ],
        ];

        foreach ($banks as $bankData) {
            $hospitalName = preg_replace('/^بنك الدم\s*-\s*|^بنك دم\s*/u', '', $bankData['name']) ?? $bankData['name'];

            DB::table('blood_banks')->updateOrInsert(
                ['code' => $bankData['code']],
                [
                    'name' => $bankData['name'],
                    'hospital_name' => $hospitalName,
                    'kind' => $bankData['kind'],
                    'city_id' => $cityIds[$bankData['city']] ?? null,
                    'address' => $bankData['address'],
                    'phone' => $bankData['phone'],
                    'phone_alt' => null,
                    'hours' => $bankData['hours'],
                    'email' => $bankData['code'] . '@wasletdam.eg',
                    'password' => $defaultPassword,
                    'lat' => $bankData['lat'],
                    'lng' => $bankData['lng'],
                    'coverage_mode' => $bankData['mode'],
                    'radius_km' => $bankData['radius'],
                    'terms_text' => 'يشترط إحضار أصل جواب المستشفى المختوم وأصل البطاقة الشخصية عند الاستلام.'
                        . ' صلاحية الحجز 4 ساعات من وقت التأكيد.',
                    'is_verified' => $bankData['verified'],
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]
            );

            $bankId = (int) DB::table('blood_banks')->where('code', $bankData['code'])->value('id');

            foreach ($bankData['cov'] as $coverCityName) {
                $coverCityId = $cityIds[$coverCityName] ?? null;
                if ($coverCityId) {
                    DB::table('blood_bank_city')->updateOrInsert(
                        ['blood_bank_id' => $bankId, 'city_id' => $coverCityId],
                        ['blood_bank_id' => $bankId, 'city_id' => $coverCityId]
                    );
                }
            }

            foreach ($defaultPresets as $preset) {
                DB::table('bank_term_presets')->updateOrInsert(
                    ['blood_bank_id' => $bankId, 'name' => $preset['name']],
                    ['text' => $preset['text'], 'created_at' => $timestamp, 'updated_at' => $timestamp]
                );
            }

            $stockRows = [];
            $priceRows = [];
            foreach ($products as $product) {
                $basePrice = match ($product->code) {
                    'blood' => $bankData['blood_price'],
                    'plasma' => $bankData['plasma_price'],
                    default => (int) $product->base_price,
                };

                foreach ($bloodTypes as $typeIndex => $bloodType) {
                    $qty = match ($product->code) {
                        'blood' => $bankData['blood'][$typeIndex],
                        'plasma' => $bankData['plasma'][$typeIndex],
                        default => max(
                            0,
                            (int) round($bankData['blood'][$typeIndex] * ($seedFactors[$product->code] ?? 0.3))
                        ),
                    };

                    $stockRows[] = [
                        'blood_bank_id' => $bankId,
                        'blood_product_id' => $product->id,
                        'blood_type' => $bloodType,
                        'quantity' => $qty,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];

                    $priceRows[] = [
                        'blood_bank_id' => $bankId,
                        'blood_product_id' => $product->id,
                        'blood_type' => $bloodType,
                        'price' => $basePrice + (str_contains($bloodType, '-') ? 100 : 0),
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }

                $tierCount = DB::table('bank_pricing_tiers')
                    ->where('blood_bank_id', $bankId)
                    ->where('blood_product_id', $product->id)
                    ->count();

                if ($tierCount === 0) {
                    $cfg = $product->code === 'blood'
                        ? $bankData['tiers']
                        : ($tierPresets[$product->code] ?? [2000, 800, 2, 1]);

                    DB::table('bank_pricing_tiers')->insert([
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'title' => 'دفع كامل بدون متبرعين',
                            'badge' => 'الأسرع',
                            'price_per_bag' => $cfg[0],
                            'donors_per_bag' => 0,
                            'donor_scope' => 'none',
                            'sort_order' => 1,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'title' => 'رسوم مخفضة + متبرعين (أي فصيلة / عام)',
                            'badge' => 'مرن',
                            'price_per_bag' => $cfg[1],
                            'donors_per_bag' => $cfg[2],
                            'donor_scope' => 'any',
                            'sort_order' => 2,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                        [
                            'blood_bank_id' => $bankId,
                            'blood_product_id' => $product->id,
                            'title' => 'رسوم مخفضة + متبرعين (نفس الفصيلة)',
                            'badge' => 'الأوفر في المتبرعين',
                            'price_per_bag' => $cfg[1],
                            'donors_per_bag' => $cfg[3],
                            'donor_scope' => 'same',
                            'sort_order' => 3,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ],
                    ]);
                }
            }

            DB::table('blood_stocks')->upsert(
                $stockRows,
                ['blood_bank_id', 'blood_product_id', 'blood_type'],
                ['quantity', 'updated_at']
            );
            DB::table('bank_type_prices')->upsert(
                $priceRows,
                ['blood_bank_id', 'blood_product_id', 'blood_type'],
                ['price', 'updated_at']
            );
        }
    }
}
