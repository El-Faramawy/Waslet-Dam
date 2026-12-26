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
            ['code' => 'thalassemia', 'label' => 'ثلاسيميا (أنيميا البحر المتوسط)', 'sort_order' => 1],
            ['code' => 'hemophilia', 'label' => 'هيموفيليا (سيولة الدم)', 'sort_order' => 2],
            ['code' => 'dialysis', 'label' => 'غسيل كلوي', 'sort_order' => 3],
            ['code' => 'leukemia', 'label' => 'أورام الدم / لوكيميا', 'sort_order' => 4],
            ['code' => 'anemia', 'label' => 'أنيميا مزمنة / منجلية', 'sort_order' => 5],
            ['code' => 'liver', 'label' => 'أمراض الكبد', 'sort_order' => 6],
            ['code' => 'other', 'label' => 'مرض مزمن آخر', 'sort_order' => 7],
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
