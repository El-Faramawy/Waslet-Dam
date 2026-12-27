<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Auth\BankLoginRequest;
use App\Services\Auth\BankAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends BankBaseController
{
    public function __construct(protected BankAuthService $authService)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (bank()->check()) {
            return redirect()->route('bank.inventory');
        }

        return view('Bank.auth.login');
    }

    public function login(BankLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->authService->login(
            (string) $validated['identifier'],
            (string) $validated['password'],
            (bool) ($validated['remember'] ?? false),
            $request
        );

        return response()->json([
            'data' => $result['ok'] ? ['redirect' => route('bank.dashboard')] : null,
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 422);
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('bank.login');
    }
}
