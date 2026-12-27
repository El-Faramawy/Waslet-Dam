<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Auth\PatientLoginRequest;
use App\Http\Requests\Site\Auth\PatientRegisterRequest;
use App\Services\Auth\PatientAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthController extends SiteBaseController
{
    public function __construct(protected PatientAuthService $authService)
    {
    }

    public function login(PatientLoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->authService->login(
            (string) $validated['phone'],
            (string) $validated['password'],
            $request
        );

        return response()->json([
            'data' => $result['ok'] ? ['redirect' => route('site.account')] : null,
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 422);
    }

    public function register(PatientRegisterRequest $request): JsonResponse
    {
        $this->authService->register($request->validated(), $request);

        return response()->json([
            'data' => ['redirect' => route('site.account')],
            'message' => 'تم إنشاء حسابك وحفظ بياناتك بنجاح.',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('site.account');
    }
}
