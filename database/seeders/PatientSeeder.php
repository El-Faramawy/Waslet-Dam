<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PatientSeeder extends Seeder
{
    public function run(): void
    {
        $cityIds = DB::table('cities')->pluck('id', 'name');
        $conditionIds = DB::table('chronic_conditions')->pluck('id', 'code');
        $timestamp = now();
        $defaultPassword = Hash::make('123456');

        // Exact 12 registered patients matching public/Site/assets/js/core/data.js (SEED_PATIENTS)
        $patients = [
            ['name' => 'أحمد محمود',
                'phone' => '01000000000',
                'blood_type' => 'B+',
                'city' => 'القاهرة',
                'address' => 'مدينة نصر',
                'hospital' => 'مستشفى القصر العيني — أمراض الدم',
                'chronic' => ['thalassemia'],
                'needs' => ['blood'],
                'days_ago' => 180],
            ['name' => 'سارة إبراهيم',
                'phone' => '01198765432',
                'blood_type' => 'A+',
                'city' => 'القاهرة',
                'address' => 'المنيل',
                'hospital' => 'القصر العيني — وحدة الكلى',
                'chronic' => ['ckd'],
                'needs' => ['blood', 'plasma'],
                'days_ago' => 160],
            ['name' => 'كريم عبد الرحمن',
                'phone' => '01022334455',
                'blood_type' => 'O+',
                'city' => 'القاهرة',
                'address' => 'المعادي',
                'hospital' => 'معهد الأورام القومي',
                'chronic' => ['cancer'],
                'needs' => ['plt_sd6', 'blood'],
                'days_ago' => 150],
            ['name' => 'مريم حسن',
                'phone' => '01144556677',
                'blood_type' => 'A-',
                'city' => 'الجيزة',
                'address' => 'الدقي',
                'hospital' => 'القصر العيني — الهيموفيليا',
                'chronic' => ['hemophilia'],
                'needs' => ['cryo', 'plasma'],
                'days_ago' => 140],
            ['name' => 'عمر طارق',
                'phone' => '01277889900',
                'blood_type' => 'O+',
                'city' => 'القاهرة',
                'address' => 'مصر الجديدة',
                'hospital' => 'مستشفى الدمرداش',
                'chronic' => ['thalassemia'],
                'needs' => ['blood'],
                'days_ago' => 130],
            ['name' => 'نورهان عادل',
                'phone' => '01555667788',
                'blood_type' => 'AB+',
                'city' => 'الجيزة',
                'address' => 'المهندسين',
                'hospital' => 'معهد الأورام',
                'chronic' => ['itp'],
                'needs' => ['plt_sd12', 'plt_md'],
                'days_ago' => 120],
            ['name' => 'مصطفى سعيد',
                'phone' => '01066778899',
                'blood_type' => 'B-',
                'city' => 'القاهرة',
                'address' => 'حلوان',
                'hospital' => 'القصر العيني — الكبد',
                'chronic' => ['liver'],
                'needs' => ['plasma', 'cryo'],
                'days_ago' => 110],
            ['name' => 'هدير محمد',
                'phone' => '01188990011',
                'blood_type' => 'A+',
                'city' => 'القاهرة',
                'address' => 'شبرا',
                'hospital' => 'مستشفى القصر العيني',
                'chronic' => ['sickle'],
                'needs' => ['blood'],
                'days_ago' => 100],
            ['name' => 'يوسف أشرف',
                'phone' => '01233445566',
                'blood_type' => 'O-',
                'city' => 'الجيزة',
                'address' => 'الهرم',
                'hospital' => 'القصر العيني — النخاع',
                'chronic' => ['aplastic'],
                'needs' => ['blood', 'plt_sd6'],
                'days_ago' => 95],
            ['name' => 'دينا شريف',
                'phone' => '01099001122',
                'blood_type' => 'B+',
                'city' => 'القاهرة',
                'address' => 'الزمالك',
                'hospital' => 'القصر العيني — أمراض الدم',
                'chronic' => ['thalassemia'],
                'needs' => ['blood'],
                'days_ago' => 90],
            ['name' => 'خالد وليد',
                'phone' => '01122113344',
                'blood_type' => 'O+',
                'city' => 'القاهرة',
                'address' => 'العباسية',
                'hospital' => 'القصر العيني',
                'chronic' => ['ckd'],
                'needs' => ['blood', 'plasma'],
                'days_ago' => 80],
            ['name' => 'إيمان جمال',
                'phone' => '01511223344',
                'blood_type' => 'A+',
                'city' => 'الجيزة',
                'address' => 'العجوزة',
                'hospital' => 'مستشفى العجوزة',
                'chronic' => ['hemophilia'],
                'needs' => ['cryo'],
                'days_ago' => 70],
        ];

        foreach ($patients as $patientData) {
            DB::table('patients')->updateOrInsert(
                ['phone' => $patientData['phone']],
                [
                    'name' => $patientData['name'],
                    'password' => $defaultPassword,
                    'blood_type' => $patientData['blood_type'],
                    'city_id' => $cityIds[$patientData['city']] ?? null,
                    'address' => $patientData['address'],
                    'hospital' => $patientData['hospital'],
                    'default_product_ids' => json_encode($patientData['needs']),
                    'is_active' => true,
                    'created_at' => $timestamp->copy()->subDays($patientData['days_ago']),
                    'updated_at' => $timestamp,
                ]
            );

            $patientId = (int) DB::table('patients')->where('phone', $patientData['phone'])->value('id');
            foreach ($patientData['chronic'] as $chronicCode) {
                $chronicId = $conditionIds[$chronicCode] ?? null;
                if ($chronicId) {
                    DB::table('patient_chronic_condition')->updateOrInsert(
                        ['patient_id' => $patientId, 'chronic_condition_id' => $chronicId],
                        ['patient_id' => $patientId, 'chronic_condition_id' => $chronicId]
                    );
                }
            }
        }
    }
}
