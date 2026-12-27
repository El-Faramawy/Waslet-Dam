<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BloodBank;
use App\Repositories\BloodBankRepository;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class BloodBankService
{
    public function __construct(protected BloodBankRepository $bankRepository)
    {
    }

    public function getDataTable(): JsonResponse
    {
        $query = $this->bankRepository->getDataTableQuery();

        return DataTables::of($query)
            ->addColumn('checkbox', fn (BloodBank $bank): string => tableCheckbox($bank->id))
            ->editColumn('code', fn (BloodBank $bank): string => '<span class="font-monospace">' . e($bank->code) . '</span>')
            ->editColumn('name', fn (BloodBank $bank): string => '<strong>' . e($bank->name) . '</strong>')
            ->addColumn('city_name', fn (BloodBank $bank): string => e($bank->city?->name ?? '-'))
            ->addColumn('total_units', fn (BloodBank $bank): string => number_format((int) ($bank->total_units ?? 0)))
            ->addColumn('coverage', fn (BloodBank $bank): string => $this->formatCoverage($bank))
            ->addColumn('verified_badge', fn (BloodBank $bank): string => $this->formatToggleButton(
                $bank->id,
                (bool) $bank->is_verified,
                'toggle-verified-btn',
                'موثّق',
                'غير موثّق'
            ))
            ->addColumn('status_badge', fn (BloodBank $bank): string => $this->formatToggleButton(
                $bank->id,
                (bool) $bank->is_active,
                'toggle-active-btn',
                'مفعل',
                'موقوف'
            ))
            ->addColumn('action', fn (BloodBank $bank): string => tableAction($bank->id, true, true))
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): BloodBank
    {
        return $this->bankRepository->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BloodBank $bank, array $data): bool
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $this->bankRepository->update($bank, $data);
    }

    public function toggleActive(BloodBank $bank): bool
    {
        $nextState = ! (bool) $bank->is_active;
        $this->bankRepository->update($bank, ['is_active' => $nextState]);

        return $nextState;
    }

    public function toggleVerified(BloodBank $bank): bool
    {
        $nextState = ! (bool) $bank->is_verified;
        $this->bankRepository->update($bank, ['is_verified' => $nextState]);

        return $nextState;
    }

    public function delete(BloodBank $bank): bool
    {
        return $this->bankRepository->delete($bank);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->bankRepository->deleteMultiple($ids);
    }

    protected function formatCoverage(BloodBank $bank): string
    {
        if ($bank->coverage_mode === 'radius') {
            return '<span class="badge badge-info px-2 py-1">نطاق ' . (int) $bank->radius_km . ' كم</span>';
        }

        return '<span class="badge badge-secondary px-2 py-1">محافظات محددة</span>';
    }

    protected function formatToggleButton(
        int $id,
        bool $enabled,
        string $cssClass,
        string $onLabel,
        string $offLabel
    ): string {
        $btnClass = $enabled ? 'btn-success' : 'btn-outline-secondary';
        $icon = $enabled ? 'fa-check' : 'fa-times';
        $label = $enabled ? $onLabel : $offLabel;

        return '<button type="button" class="btn btn-sm ' . $btnClass . ' ' . $cssClass . '"'
            . ' data-id="' . $id . '"><i class="fa ' . $icon . ' ml-1"></i>' . $label . '</button>';
    }
}
