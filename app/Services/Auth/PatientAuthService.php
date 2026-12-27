<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Patient;
use App\Repositories\PatientRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PatientAuthService
{
    public function __construct(protected PatientRepository $patientRepository)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data, Request $request): Patient
    {
        $conditionIds = $data['chronic_condition_ids'] ?? [];
        unset($data['chronic_condition_ids'], $data['password_confirmation']);

        $data['is_active'] = true;

        $patient = $this->patientRepository->create($data);

        if ($conditionIds !== []) {
            $this->patientRepository->syncConditions($patient, array_map('intval', $conditionIds));
        }

        Auth::guard('patient')->login($patient);
        $request->session()->regenerate();

        return $patient;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function login(string $phone, string $password, Request $request): array
    {
        $credentials = [
            'phone' => $phone,
            'password' => $password,
        ];

        if (! Auth::guard('patient')->attempt($credentials, true)) {
            return [
                'ok' => false,
                'message' => 'رقم الموبايل أو كلمة المرور غير صحيحة.',
            ];
        }

        $patient = Auth::guard('patient')->user();
        if ($patient instanceof Patient && ! $patient->is_active) {
            Auth::guard('patient')->logout();

            return [
                'ok' => false,
                'message' => __('messages.auth.account_inactive'),
            ];
        }

        $request->session()->regenerate();

        return [
            'ok' => true,
            'message' => __('messages.auth.login_success'),
        ];
    }

    public function logout(Request $request): void
    {
        Auth::guard('patient')->logout();
        $request->session()->regenerateToken();
    }
}
