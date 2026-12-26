<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $governorates = [
            ['name' => 'القاهرة', 'capital_city' => 'القاهرة', 'lat' => 30.0444, 'lng' => 31.2357],
            ['name' => 'الجيزة', 'capital_city' => 'الجيزة', 'lat' => 30.0131, 'lng' => 31.2089],
            ['name' => 'الإسكندرية', 'capital_city' => 'الإسكندرية', 'lat' => 31.2001, 'lng' => 29.9187],
            ['name' => 'القليوبية', 'capital_city' => 'بنها', 'lat' => 30.4660, 'lng' => 31.1858],
            ['name' => 'الدقهلية', 'capital_city' => 'المنصورة', 'lat' => 31.0409, 'lng' => 31.3785],
            ['name' => 'الشرقية', 'capital_city' => 'الزقازيق', 'lat' => 30.5877, 'lng' => 31.5020],
            ['name' => 'الغربية', 'capital_city' => 'طنطا', 'lat' => 30.7865, 'lng' => 31.0004],
            ['name' => 'المنوفية', 'capital_city' => 'شبين الكوم', 'lat' => 30.5590, 'lng' => 31.0100],
            ['name' => 'البحيرة', 'capital_city' => 'دمنهور', 'lat' => 31.0341, 'lng' => 30.4682],
            ['name' => 'كفر الشيخ', 'capital_city' => 'كفر الشيخ', 'lat' => 31.1107, 'lng' => 30.9388],
            ['name' => 'دمياط', 'capital_city' => 'دمياط', 'lat' => 31.4165, 'lng' => 31.8133],
            ['name' => 'بورسعيد', 'capital_city' => 'بورسعيد', 'lat' => 31.2653, 'lng' => 32.3019],
            ['name' => 'الإسماعيلية', 'capital_city' => 'الإسماعيلية', 'lat' => 30.5965, 'lng' => 32.2715],
            ['name' => 'السويس', 'capital_city' => 'السويس', 'lat' => 29.9668, 'lng' => 32.5498],
            ['name' => 'الفيوم', 'capital_city' => 'الفيوم', 'lat' => 29.3084, 'lng' => 30.8428],
            ['name' => 'بني سويف', 'capital_city' => 'بني سويف', 'lat' => 29.0661, 'lng' => 31.0994],
            ['name' => 'المنيا', 'capital_city' => 'المنيا', 'lat' => 28.1099, 'lng' => 30.7503],
            ['name' => 'أسيوط', 'capital_city' => 'أسيوط', 'lat' => 27.1783, 'lng' => 31.1859],
            ['name' => 'سوهاج', 'capital_city' => 'سوهاج', 'lat' => 26.5591, 'lng' => 31.6957],
            ['name' => 'قنا', 'capital_city' => 'قنا', 'lat' => 26.1551, 'lng' => 32.7160],
            ['name' => 'الأقصر', 'capital_city' => 'الأقصر', 'lat' => 25.6872, 'lng' => 32.6396],
            ['name' => 'أسوان', 'capital_city' => 'أسوان', 'lat' => 24.0889, 'lng' => 32.8998],
            ['name' => 'البحر الأحمر', 'capital_city' => 'الغردقة', 'lat' => 27.2579, 'lng' => 33.8116],
            ['name' => 'مطروح', 'capital_city' => 'مرسى مطروح', 'lat' => 31.3543, 'lng' => 27.2373],
            ['name' => 'شمال سيناء', 'capital_city' => 'العريش', 'lat' => 31.1316, 'lng' => 33.7984],
            ['name' => 'جنوب سيناء', 'capital_city' => 'الطور', 'lat' => 28.2416, 'lng' => 33.6222],
            ['name' => 'الوادي الجديد', 'capital_city' => 'الخارجة', 'lat' => 25.4390, 'lng' => 30.5586],
        ];

        foreach ($governorates as $index => $governorate) {
            City::updateOrCreate(
                ['name' => $governorate['name']],
                [
                    'capital_city' => $governorate['capital_city'],
                    'lat' => $governorate['lat'],
                    'lng' => $governorate['lng'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
