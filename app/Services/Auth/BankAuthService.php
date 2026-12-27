<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Repositories\BloodBankRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class BankAuthService
{
    public function __construct(protected BloodBankRepository $bankRepository)
    {
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function login(string $identifier, string $password, bool $remember, Request $request): array
    {
        $bank = $this->bankRepository->findByLogin(trim($identifier));

        if ($bank === null || ! Hash::check($password, $bank->password)) {
            return [
                'ok' => false,
                'message' => 'كود البنك / البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ];
        }

        if (! $bank->is_active) {
            return [
                'ok' => false,
                'message' => __('messages.auth.account_inactive'),
            ];
        }

        Auth::guard('bank')->login($bank, $remember);
        $request->session()->regenerate();

        return [
            'ok' => true,
            'message' => __('messages.auth.login_success'),
        ];
    }

    public function logout(Request $request): void
    {
        Auth::guard('bank')->logout();
        $request->session()->regenerateToken();
    }
}
