<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('settings')->updateOrInsert(
            ['id' => 1],
            [
                'name' => 'وصلة دم | Waslet Dam',
                'phone' => '19999',
                'whatsapp' => '01000000000',
                'email' => 'support@wasletdam.eg',
                'address' => 'القاهرة — جمهورية مصر العربية',
                'working_hours' => '24 ساعة / طوال أيام الأسبوع',
                'about_us' => 'منصة إنسانية تربط المرضى ببنوك الدم والمستشفيات لمعرفة توافر المشتقات الدموية لحظياً'
                    . ' والحجز الفوري أو إرسال طلب موحّد لجميع البنوك القريبة.',
                'terms_conditions' => 'يلتزم المستخدم بإحضار جواب المستشفى والبطاقة الشخصية عند الاستلام من بنك الدم.',
                'privacy_policy' => 'يتم حفظ المستندات والبيانات الطبية بأمان وتُستخدم فقط لتسهيل إجراءات طلب الدم.',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
