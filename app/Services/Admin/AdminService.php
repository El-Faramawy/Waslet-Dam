<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Admin;
use App\Repositories\AdminRepository;
use DomainException;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class AdminService
{
    public function __construct(
        protected AdminRepository $repository
    ) {
    }

    public function getDataTable(): JsonResponse
    {
        $currentAdminId = (int) (admin()->id() ?? 0);
        $query = $this->repository->getDataTableQuery($currentAdminId);

        return DataTables::of($query)
            ->editColumn('name', fn (Admin $admin): string => e($admin->name))
            ->editColumn('email', fn (Admin $admin): string => e($admin->email))
            ->editColumn('phone', fn (Admin $admin): string => e($admin->phone ?? '-'))
            ->addColumn('status_badge', fn (Admin $admin): string => tableStatus((bool) $admin->is_active))
            ->addColumn('action', fn (Admin $admin): string => tableAction($admin->id, true, true))
            ->addColumn('checkbox', fn (Admin $admin): string => tableCheckbox($admin->id))
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Admin
    {
        return $this->repository->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Admin $admin, array $data): bool
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $this->repository->update($admin, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Admin $admin, array $data): bool
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }
        unset($data['confirm_password']);

        return $this->repository->update($admin, $data);
    }

    public function delete(Admin $admin): bool
    {
        if ($admin->id === (int) admin()->id()) {
            throw new DomainException(__('messages.general.cannot_delete_self'));
        }

        return $this->repository->delete($admin);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        $safeIds = array_diff($ids, [(int) admin()->id()]);

        return ! empty($safeIds) ? $this->repository->deleteMultiple($safeIds) : 0;
    }
}
