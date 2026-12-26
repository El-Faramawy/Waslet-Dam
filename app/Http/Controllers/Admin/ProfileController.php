<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\UpdateProfileRequest;
use App\Models\Admin;
use App\Services\Admin\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(protected AdminService $adminService)
    {
    }

    public function index(): View
    {
        /** @var Admin $admin */
        $admin = admin()->user();

        return view('Admin.Profile.index', compact('admin'));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = admin()->user();

        $this->adminService->updateProfile($admin, $request->validated());

        return response()->json([
            'message' => __('messages.general.updated_success'),
        ]);
    }
}
