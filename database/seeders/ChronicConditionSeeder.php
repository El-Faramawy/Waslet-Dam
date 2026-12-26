<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChronicConditionSeeder extends Seeder
{
    public function run(): void
    {
        $conditions = [
            ['code' => 'thalassemia', 'label' => 'أنيميا البحر المتوسط (الثلاسيميا)', 'sort_order' => 1],
            ['code' => 'sickle', 'label' => 'الأنيميا المنجلية', 'sort_order' => 2],
            ['code' => 'hemophilia', 'label' => 'الهيموفيليا (سيولة الدم)', 'sort_order' => 3],
            ['code' => 'ckd', 'label' => 'الفشل الكلوي / الغسيل الكلوي', 'sort_order' => 4],
            ['code' => 'cancer', 'label' => 'الأورام / سرطان الدم (علاج كيماوي)', 'sort_order' => 5],
            ['code' => 'aplastic', 'label' => 'الأنيميا اللاتنسجية / فشل النخاع', 'sort_order' => 6],
            ['code' => 'itp', 'label' => 'نقص الصفائح المناعي (ITP)', 'sort_order' => 7],
            ['code' => 'liver', 'label' => 'أمراض الكبد المزمنة', 'sort_order' => 8],
            ['code' => 'other', 'label' => 'مرض مزمن آخر', 'sort_order' => 9],
        ];

        $timestamp = now();
        foreach ($conditions as $condition) {
            DB::table('chronic_conditions')->updateOrInsert(
                ['code' => $condition['code']],
                array_merge($condition, [
                    'is_active' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ])
            );
        }
    }
}
