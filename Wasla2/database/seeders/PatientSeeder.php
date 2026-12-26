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

        $patients = [
            [
                'name' => 'أحمد محمود',
                'phone' => '01000000000',
                'blood_type' => 'B+',
                'city' => 'القاهرة',
                'hospital' => 'مستشفى الدمرداش — أمراض الدم',
                'chronic' => ['thalassemia'],
                'needs' => ['blood'],
            ],
            [
                'name' => 'منى حسن علي',
                'phone' => '01112223334',
                'blood_type' => 'O-',
                'city' => 'الجيزة',
                'hospital' => 'معهد ناصر',
                'chronic' => ['hemophilia'],
                'needs' => ['cryo', 'plasma'],
            ],
            [
                'name' => 'كريم سامي',
                'phone' => '01223344556',
                'blood_type' => 'A+',
                'city' => 'القاهرة',
                'hospital' => 'مستشفى القصر العيني',
                'chronic' => ['dialysis'],
                'needs' => ['blood', 'plt_sd6'],
            ],
        ];

        foreach ($patients as $patientData) {
            DB::table('patients')->updateOrInsert(
                ['phone' => $patientData['phone']],
                [
                    'name' => $patientData['name'],
                    'password' => Hash::make('123456'),
                    'blood_type' => $patientData['blood_type'],
                    'city_id' => $cityIds[$patientData['city']] ?? null,
                    'hospital' => $patientData['hospital'],
                    'default_product_ids' => json_encode($patientData['needs']),
                    'is_active' => true,
                    'created_at' => $timestamp,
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
