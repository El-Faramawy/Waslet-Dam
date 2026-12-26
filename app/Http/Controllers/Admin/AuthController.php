<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (admin()->check()) {
            return redirect()->route('admin.home');
        }

        return view('Admin.auth.login');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        if (! admin()->attempt($request->validated())) {
            return response()->json([
                'errors' => [__('messages.auth.invalid_credentials')],
            ], 422);
        }

        $request->session()->regenerate();

        return response()->json([
            'message' => __('messages.auth.login_success'),
            'url' => route('admin.home'),
        ]);
    }

    public function logout(): RedirectResponse
    {
        admin()->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        my_toaster(__('messages.auth.logout_success'), 'warning');

        return redirect()->route('login');
    }
}
