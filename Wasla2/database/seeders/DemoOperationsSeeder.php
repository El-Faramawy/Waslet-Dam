<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoOperationsSeeder extends Seeder
{
    public function run(): void
    {
        $kasrId = (int) DB::table('blood_banks')->where('code', 'kasr')->value('id');
        $cairoId = (int) DB::table('cities')->where('name', 'القاهرة')->value('id');
        $bloodId = (int) DB::table('blood_products')->where('code', 'blood')->value('id');
        $plasmaId = (int) DB::table('blood_products')->where('code', 'plasma')->value('id');
        $patientId = (int) DB::table('patients')->where('phone', '01000000000')->value('id');

        if (! $kasrId || ! $bloodId || ! $plasmaId) {
            return;
        }

        $now = now();

        // 1. Sample completed booking > 24h ago (revealed mutual ratings)
        DB::table('bookings')->updateOrInsert(
            ['code' => 'WD-10001'],
            [
                'blood_bank_id' => $kasrId,
                'patient_id' => $patientId ?: null,
                'source' => 'direct',
                'patient_name' => 'أحمد محمود',
                'phone' => '01000000000',
                'hospital' => 'مستشفى الدمرداش',
                'total_bags' => 2,
                'total_amount' => 1150,
                'donors_required' => 1,
                'status' => 'done',
                'completed_at' => $now->copy()->subDays(3),
                'created_at' => $now->copy()->subDays(3)->subHours(2),
                'updated_at' => $now->copy()->subDays(3),
            ]
        );

        $olderBookingId = (int) DB::table('bookings')->where('code', 'WD-10001')->value('id');
        if ($olderBookingId) {
            DB::table('booking_items')->updateOrInsert(
                ['booking_id' => $olderBookingId, 'blood_product_id' => $bloodId, 'blood_type' => 'B+'],
                [
                    'bags' => 2,
                    'tier_title' => 'متبرع واحد بديل + رسوم مخفضة',
                    'unit_price' => 450,
                    'subtotal' => 900,
                    'donors_required' => 1,
                    'donor_scope' => 'any',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            DB::table('booking_ratings')->updateOrInsert(
                ['booking_id' => $olderBookingId, 'rater_type' => 'patient'],
                ['rater_id' => $patientId ?: null, 'score' => 5, 'comment' => 'خدمة ممتازة وتجهيز سريع جداً للطلب.', 'created_at' => $now->copy()->subDays(3), 'updated_at' => $now->copy()->subDays(3)]
            );
            DB::table('booking_ratings')->updateOrInsert(
                ['booking_id' => $olderBookingId, 'rater_type' => 'bank'],
                ['rater_id' => $kasrId, 'score' => 5, 'comment' => 'التزام ممتاز بالمواعيد والمستندات.', 'created_at' => $now->copy()->subDays(3), 'updated_at' => $now->copy()->subDays(3)]
            );
        }

        // 2. Sample completed booking < 24h ago (active blind rating window)
        DB::table('bookings')->updateOrInsert(
            ['code' => 'WD-10002'],
            [
                'blood_bank_id' => $kasrId,
                'patient_id' => $patientId ?: null,
                'source' => 'direct',
                'patient_name' => 'أحمد محمود',
                'phone' => '01000000000',
                'hospital' => 'مستشفى القصر العيني',
                'total_bags' => 1,
                'total_amount' => 550,
                'donors_required' => 0,
                'status' => 'done',
                'completed_at' => $now->copy()->subHours(2),
                'created_at' => $now->copy()->subHours(4),
                'updated_at' => $now->copy()->subHours(2),
            ]
        );

        // 3. Sample open broadcast request (Uber-like)
        DB::table('blood_requests')->updateOrInsert(
            ['code' => 'REQ-20001'],
            [
                'patient_id' => $patientId ?: null,
                'city_id' => $cairoId ?: null,
                'patient_name' => 'سارة إبراهيم',
                'phone' => '01055443322',
                'hospital' => 'معهد الأورام القومي',
                'lat' => 30.025000,
                'lng' => 31.233000,
                'urgency' => 'urgent',
                'status' => 'open',
                'created_at' => $now->copy()->subMinutes(25),
                'updated_at' => $now->copy()->subMinutes(25),
            ]
        );

        $requestId = (int) DB::table('blood_requests')->where('code', 'REQ-20001')->value('id');
        if ($requestId && DB::table('blood_request_items')->where('blood_request_id', $requestId)->count() === 0) {
            DB::table('blood_request_items')->insert([
                ['blood_request_id' => $requestId, 'blood_product_id' => $bloodId, 'blood_type' => 'A+', 'bags' => 2, 'created_at' => $now, 'updated_at' => $now],
                ['blood_request_id' => $requestId, 'blood_product_id' => $plasmaId, 'blood_type' => 'A+', 'bags' => 2, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // 4. Sample bank notifications
        if (DB::table('bank_notifications')->where('blood_bank_id', $kasrId)->count() === 0) {
            DB::table('bank_notifications')->insert([
                ['blood_bank_id' => $kasrId, 'type' => 'new_request', 'reference_code' => 'REQ-20001', 'title' => 'طلب عاجل جديد REQ-20001', 'message' => 'دم A+ ×2، بلازما A+ ×2 — القاهرة', 'read_at' => null, 'created_at' => $now->copy()->subMinutes(25), 'updated_at' => $now->copy()->subMinutes(25)],
                ['blood_bank_id' => $kasrId, 'type' => 'booking_done', 'reference_code' => 'WD-10002', 'title' => 'تم تسليم الطلب WD-10002 — متاح التقييم الآن', 'message' => 'يمكنك تقييم العميل خلال 24 ساعة.', 'read_at' => null, 'created_at' => $now->copy()->subHours(2), 'updated_at' => $now->copy()->subHours(2)],
            ]);
        }

        // 5. Sample contact message for Admin Dashboard
        if (DB::table('contact_messages')->count() === 0) {
            DB::table('contact_messages')->insert([
                'city_id' => $cairoId ?: null,
                'name' => 'أحمد محمود',
                'phone' => '01000000000',
                'subject' => 'استفسار عن حجز',
                'message' => 'هل تتوفر صفائح متبرع واحد فصيلة B+ مساء اليوم؟',
                'is_read' => false,
                'created_at' => $now->copy()->subHour(),
                'updated_at' => $now->copy()->subHour(),
            ]);
        }
    }
}
