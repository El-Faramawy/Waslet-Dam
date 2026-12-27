<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoOperationsSeeder extends Seeder
{
    public function run(): void
    {
        $bankIds = DB::table('blood_banks')->pluck('id', 'code');
        $cityIds = DB::table('cities')->pluck('id', 'name');
        $productIds = DB::table('blood_products')->pluck('id', 'code');
        $patientIds = DB::table('patients')->pluck('id', 'phone');

        $kasrId = (int) ($bankIds['kasr'] ?? 0);
        $nbtsId = (int) ($bankIds['nbts'] ?? 0);
        $cairoId = (int) ($cityIds['القاهرة'] ?? 0);
        $gizaId = (int) ($cityIds['الجيزة'] ?? 0);

        if (! $kasrId || ! $nbtsId) {
            return;
        }

        $now = now();
        $noDonor = 'دفع كامل بدون متبرعين';
        $anyDonor = 'رسوم مخفضة + متبرعين (أي فصيلة / عام)';
        $sameDonor = 'رسوم مخفضة + متبرعين (نفس الفصيلة)';

        // Exact 26 bookings matching public/Site/assets/js/core/data.js (SEED_BOOKINGS)
        $bookings = [
            // Today (kasr)
            ['code' => 'WD-48217',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'محمود عبد الله',
                'phone' => '01012345678',
                'source' => 'direct',
                'status' => 'pending',
                'mins_ago' => 25,
                'total' => 2000,
                'donors' => 4,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'O+', 2, $sameDonor, 1000, 4, 'same']]],
            ['code' => 'WD-48190',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'سارة إبراهيم',
                'phone' => '01198765432',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 95,
                'total' => 900,
                'donors' => 2,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['plasma', 'A+', 2, $sameDonor, 450, 2, 'same']]],
            ['code' => 'WD-48175',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'أحمد محمود',
                'phone' => '01000000000',
                'source' => 'request',
                'status' => 'done',
                'mins_ago' => 180,
                'total' => 2000,
                'donors' => 4,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'B+', 2, $sameDonor, 1000, 4, 'same']]],
            ['code' => 'WD-48160',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'كريم عبد الرحمن',
                'phone' => '01022334455',
                'source' => 'request',
                'status' => 'accepted',
                'mins_ago' => 240,
                'total' => 7200,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['plt_sd6', 'O+', 2, $noDonor, 3600, 0, 'none']]],
            // This week (kasr)
            ['code' => 'WD-47910',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'أحمد محمود',
                'phone' => '01000000000',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 2 * 1440,
                'total' => 3000,
                'donors' => 12,
                'tier' => $anyDonor,
                'donor_sum' => 'أي فصيلة / عام',
                'items' => [['blood', 'B+', 3, $anyDonor, 1000, 12, 'any']]],
            ['code' => 'WD-47840',
                'bank' => $kasrId,
                'city' => $gizaId,
                'patient' => 'مريم حسن',
                'phone' => '01144556677',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 3 * 1440,
                'total' => 6800,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['cryo', 'A-', 4, $noDonor, 1700, 0, 'none']]],
            ['code' => 'WD-47780',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'عمر طارق',
                'phone' => '01277889900',
                'source' => 'request',
                'status' => 'done',
                'mins_ago' => 4 * 1440,
                'total' => 10000,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['blood', 'O+', 2, $noDonor, 5000, 0, 'none']]],
            ['code' => 'WD-47712',
                'bank' => $kasrId,
                'city' => $gizaId,
                'patient' => 'نورهان عادل',
                'phone' => '01555667788',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 5 * 1440,
                'total' => 5800,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['plt_sd12', 'AB+', 1, $noDonor, 5800, 0, 'none']]],
            ['code' => 'WD-47655',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'طارق فتحي',
                'phone' => '01033441122',
                'source' => 'direct',
                'status' => 'cancelled',
                'mins_ago' => 5 * 1440 + 120,
                'total' => 5000,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['blood', 'A+', 1, $noDonor, 5000, 0, 'none']]],
            // This month (kasr)
            ['code' => 'WD-47210',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'كريم عبد الرحمن',
                'phone' => '01022334455',
                'source' => 'request',
                'status' => 'done',
                'mins_ago' => 9 * 1440,
                'total' => 9200,
                'donors' => 4,
                'tier' => 'خيارات مخصصة لكل مشتق',
                'donor_sum' => '4 متبرعين من نفس فصيلة O+',
                'items' => [['blood', 'O+', 2, $sameDonor, 1000, 4, 'same'], ['plt_sd6', 'O+', 2, $noDonor, 3600, 0, 'none']]],
            ['code' => 'WD-47120',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'مصطفى سعيد',
                'phone' => '01066778899',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 11 * 1440,
                'total' => 4500,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['plasma', 'B-', 3, $noDonor, 1500, 0, 'none']]],
            ['code' => 'WD-47030',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'هدير محمد',
                'phone' => '01188990011',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 14 * 1440,
                'total' => 2000,
                'donors' => 4,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'A+', 2, $sameDonor, 1000, 4, 'same']]],
            ['code' => 'WD-46940',
                'bank' => $kasrId,
                'city' => $gizaId,
                'patient' => 'يوسف أشرف',
                'phone' => '01233445566',
                'source' => 'request',
                'status' => 'done',
                'mins_ago' => 16 * 1440,
                'total' => 2200,
                'donors' => 4,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'O-', 2, $sameDonor, 1100, 4, 'same']]],
            ['code' => 'WD-46880',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'دينا شريف',
                'phone' => '01099001122',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 19 * 1440,
                'total' => 2000,
                'donors' => 8,
                'tier' => $anyDonor,
                'donor_sum' => 'أي فصيلة / عام',
                'items' => [['blood', 'B+', 2, $anyDonor, 1000, 8, 'any']]],
            ['code' => 'WD-46790',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'خالد وليد',
                'phone' => '01122113344',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 22 * 1440,
                'total' => 1000,
                'donors' => 2,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'O+', 1, $sameDonor, 1000, 2, 'same']]],
            ['code' => 'WD-46710',
                'bank' => $kasrId,
                'city' => $gizaId,
                'patient' => 'إيمان جمال',
                'phone' => '01511223344',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 25 * 1440,
                'total' => 1800,
                'donors' => 3,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['cryo', 'A+', 3, $sameDonor, 600, 3, 'same']]],
            ['code' => 'WD-46650',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'سارة إبراهيم',
                'phone' => '01198765432',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 27 * 1440,
                'total' => 10000,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['blood', 'A+', 2, $noDonor, 5000, 0, 'none']]],
            // Earlier this year (kasr)
            ['code' => 'WD-45100',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'أحمد محمود',
                'phone' => '01000000000',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 45 * 1440,
                'total' => 4000,
                'donors' => 8,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'B+', 4, $sameDonor, 1000, 8, 'same']]],
            ['code' => 'WD-44820',
                'bank' => $kasrId,
                'city' => $gizaId,
                'patient' => 'مريم حسن',
                'phone' => '01144556677',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 62 * 1440,
                'total' => 3500,
                'donors' => 5,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['cryo', 'A-', 5, $sameDonor, 700, 5, 'same']]],
            ['code' => 'WD-44210',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'عمر طارق',
                'phone' => '01277889900',
                'source' => 'request',
                'status' => 'done',
                'mins_ago' => 92 * 1440,
                'total' => 15000,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['blood', 'O+', 3, $noDonor, 5000, 0, 'none']]],
            ['code' => 'WD-43900',
                'bank' => $kasrId,
                'city' => $gizaId,
                'patient' => 'نورهان عادل',
                'phone' => '01555667788',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 120 * 1440,
                'total' => 3600,
                'donors' => 4,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['plt_md', 'AB+', 4, $sameDonor, 900, 4, 'same']]],
            ['code' => 'WD-43400',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'هدير محمد',
                'phone' => '01188990011',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 155 * 1440,
                'total' => 3000,
                'donors' => 12,
                'tier' => $anyDonor,
                'donor_sum' => 'أي فصيلة / عام',
                'items' => [['blood', 'A+', 3, $anyDonor, 1000, 12, 'any']]],
            ['code' => 'WD-42950',
                'bank' => $kasrId,
                'city' => $cairoId,
                'patient' => 'مصطفى سعيد',
                'phone' => '01066778899',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 200 * 1440,
                'total' => 6000,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['plasma', 'B-', 4, $noDonor, 1500, 0, 'none']]],
            // NBTS
            ['code' => 'WD-48102',
                'bank' => $nbtsId,
                'city' => $gizaId,
                'patient' => 'أحمد محمود',
                'phone' => '01000000000',
                'source' => 'direct',
                'status' => 'pending',
                'mins_ago' => 60,
                'total' => 1600,
                'donors' => 4,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['blood', 'B+', 2, $sameDonor, 800, 4, 'same']]],
            ['code' => 'WD-47995',
                'bank' => $nbtsId,
                'city' => $gizaId,
                'patient' => 'يوسف أشرف',
                'phone' => '01233445566',
                'source' => 'request',
                'status' => 'done',
                'mins_ago' => 2 * 1440,
                'total' => 7400,
                'donors' => 0,
                'tier' => $noDonor,
                'donor_sum' => 'بدون متبرعين',
                'items' => [['plt_sd6', 'O-', 2, $noDonor, 3700, 0, 'none']]],
            ['code' => 'WD-47510',
                'bank' => $nbtsId,
                'city' => $gizaId,
                'patient' => 'مريم حسن',
                'phone' => '01144556677',
                'source' => 'direct',
                'status' => 'done',
                'mins_ago' => 10 * 1440,
                'total' => 2100,
                'donors' => 3,
                'tier' => $sameDonor,
                'donor_sum' => 'نفس الفصيلة',
                'items' => [['cryo', 'A-', 3, $sameDonor, 700, 3, 'same']]],
        ];

        $doneIndex = 0;
        $firstPatientId = (int) ($patientIds['01000000000'] ?? 0);

        foreach ($bookings as $bookingData) {
            $createdAt = $now->copy()->subMinutes($bookingData['mins_ago']);
            $completedAt = $bookingData['status'] === 'done' ? $createdAt->copy()->addMinutes(45) : null;
            $acceptedAt = in_array($bookingData['status'], ['accepted', 'done'], true)
                ? $createdAt->copy()->addMinutes(15)
                : null;
            $cancelledAt = $bookingData['status'] === 'cancelled'
                ? $createdAt->copy()->addMinutes(30)
                : null;

            $totalBags = array_sum(array_column($bookingData['items'], 2));
            $patientId = isset($patientIds[$bookingData['phone']]) ? (int) $patientIds[$bookingData['phone']] : null;

            DB::table('bookings')->updateOrInsert(
                ['code' => $bookingData['code']],
                [
                    'blood_bank_id' => $bookingData['bank'],
                    'patient_id' => $patientId,
                    'city_id' => $bookingData['city'] ?: null,
                    'source' => $bookingData['source'],
                    'patient_name' => $bookingData['patient'],
                    'phone' => $bookingData['phone'],
                    'total_bags' => $totalBags,
                    'total_amount' => $bookingData['total'],
                    'donors_required' => $bookingData['donors'],
                    'tier_title' => $bookingData['tier'],
                    'donor_summary' => $bookingData['donor_sum'],
                    'status' => $bookingData['status'],
                    'accepted_at' => $acceptedAt,
                    'completed_at' => $completedAt,
                    'cancelled_at' => $cancelledAt,
                    'created_at' => $createdAt,
                    'updated_at' => $completedAt ?? $createdAt,
                ]
            );

            $bookingId = (int) DB::table('bookings')->where('code', $bookingData['code'])->value('id');
            DB::table('booking_items')->where('booking_id', $bookingId)->delete();

            foreach ($bookingData['items'] as $item) {
                [$productCode, $bloodType, $bags, $tierTitle, $unitPrice, $donorsReq, $donorScope] = $item;
                $productId = (int) ($productIds[$productCode] ?? 0);
                if (! $productId) {
                    continue;
                }

                DB::table('booking_items')->insert([
                    'booking_id' => $bookingId,
                    'blood_product_id' => $productId,
                    'blood_type' => $bloodType,
                    'bags' => $bags,
                    'tier_title' => $tierTitle,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $bags,
                    'donors_required' => $donorsReq,
                    'donor_scope' => $donorScope,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }

            // Seed revealed mutual ratings on 4 older completed bookings (> 24h)
            if ($bookingData['status'] === 'done') {
                if ($completedAt && $now->diffInHours($completedAt) >= 24 && $doneIndex >= 1 && $doneIndex <= 4) {
                    $bScore = $doneIndex % 2 === 0 ? 5 : 4;
                    $pScore = $doneIndex % 3 === 0 ? 4 : 5;

                    DB::table('booking_ratings')->updateOrInsert(
                        ['booking_id' => $bookingId, 'rater_type' => 'patient'],
                        [
                            'rater_id' => $patientId,
                            'score' => $bScore,
                            'comment' => $doneIndex % 2 === 0
                                ? 'خدمة سريعة وتعامل محترم جداً في بنك الدم.'
                                : 'تجهيز الطلب كان في الموعد المحدد.',
                            'created_at' => $completedAt->copy()->addHours(2),
                            'updated_at' => $completedAt->copy()->addHours(2),
                        ]
                    );
                    DB::table('booking_ratings')->updateOrInsert(
                        ['booking_id' => $bookingId, 'rater_type' => 'bank'],
                        [
                            'rater_id' => $bookingData['bank'],
                            'score' => $pScore,
                            'comment' => $doneIndex % 3 === 0
                                ? 'حضر في الموعد مع كامل المستندات.'
                                : 'التزام ممتاز واحترام لمواعيد الاستلام.',
                            'created_at' => $completedAt->copy()->addHours(3),
                            'updated_at' => $completedAt->copy()->addHours(3),
                        ]
                    );
                }
                $doneIndex++;
            }
        }

        // Broadcast request REQ-30418 matching SEED_REQUESTS in data.js
        DB::table('blood_requests')->updateOrInsert(
            ['code' => 'REQ-30418'],
            [
                'patient_id' => null,
                'city_id' => $cairoId ?: null,
                'patient_name' => 'منى السيد',
                'phone' => '01098765432',
                'hospital' => 'مستشفى الحسين الجامعي — الرعاية المركزة',
                'lat' => 30.048000,
                'lng' => 31.262000,
                'location_label' => 'الحسين، القاهرة',
                'location_source' => 'gps',
                'urgency' => 'urgent',
                'status' => 'open',
                'created_at' => $now->copy()->subMinutes(7),
                'updated_at' => $now->copy()->subMinutes(7),
            ]
        );

        $requestId = (int) DB::table('blood_requests')->where('code', 'REQ-30418')->value('id');
        $bloodId = (int) ($productIds['blood'] ?? 0);
        if ($requestId && $bloodId) {
            DB::table('blood_request_items')->where('blood_request_id', $requestId)->delete();
            DB::table('blood_request_items')->insert([
                'blood_request_id' => $requestId,
                'blood_product_id' => $bloodId,
                'blood_type' => 'A+',
                'bags' => 2,
                'created_at' => $now->copy()->subMinutes(7),
                'updated_at' => $now->copy()->subMinutes(7),
            ]);
        }

        // Bank notifications
        if (DB::table('bank_notifications')->where('blood_bank_id', $kasrId)->count() === 0) {
            DB::table('bank_notifications')->insert([
                [
                    'blood_bank_id' => $kasrId,
                    'type' => 'new_request',
                    'reference_code' => 'REQ-30418',
                    'title' => 'طلب عاجل جديد REQ-30418',
                    'message' => 'دم A+ ×2 — القاهرة (مستشفى الحسين الجامعي)',
                    'read_at' => null,
                    'created_at' => $now->copy()->subMinutes(7),
                    'updated_at' => $now->copy()->subMinutes(7),
                ],
                [
                    'blood_bank_id' => $kasrId,
                    'type' => 'new_booking',
                    'reference_code' => 'WD-48217',
                    'title' => 'حجز مباشر جديد WD-48217',
                    'message' => 'محمود عبد الله — دم O+ ×2',
                    'read_at' => null,
                    'created_at' => $now->copy()->subMinutes(25),
                    'updated_at' => $now->copy()->subMinutes(25),
                ],
                [
                    'blood_bank_id' => $kasrId,
                    'type' => 'booking_done',
                    'reference_code' => 'WD-48190',
                    'title' => 'تم تسليم الطلب WD-48190 — متاح التقييم الآن',
                    'message' => 'يمكنك تقييم العميل خلال 24 ساعة من إتمام الطلب.',
                    'read_at' => null,
                    'created_at' => $now->copy()->subMinutes(50),
                    'updated_at' => $now->copy()->subMinutes(50),
                ],
            ]);
        }

        // Patient notification
        if ($firstPatientId && DB::table('patient_notifications')->where('patient_id', $firstPatientId)->count() === 0) {
            $recentBookingId = (int) DB::table('bookings')->where('code', 'WD-48175')->value('id');
            DB::table('patient_notifications')->insert([
                'patient_id' => $firstPatientId,
                'blood_request_id' => null,
                'booking_id' => $recentBookingId ?: null,
                'type' => 'booking_done',
                'reference_code' => 'WD-48175',
                'title' => 'تم تسليم طلبك WD-48175',
                'message' => 'يمكنك تقييم بنك الدم خلال 24 ساعة من إتمام الطلب.',
                'read_at' => null,
                'created_at' => $now->copy()->subHours(2),
                'updated_at' => $now->copy()->subHours(2),
            ]);
        }

        // Sample contact message for Admin Dashboard
        if (DB::table('contact_messages')->count() === 0) {
            DB::table('contact_messages')->insert([
                'code' => 'MSG-10001',
                'source' => 'client',
                'blood_bank_id' => null,
                'city_id' => $cairoId ?: null,
                'name' => 'أحمد محمود',
                'phone' => '01000000000',
                'email' => null,
                'subject' => 'استفسار عن حجز',
                'priority' => 'normal',
                'message' => 'هل تتوفر صفائح متبرع واحد فصيلة B+ مساء اليوم؟',
                'is_read' => false,
                'created_at' => $now->copy()->subHour(),
                'updated_at' => $now->copy()->subHour(),
            ]);
        }
    }
}
