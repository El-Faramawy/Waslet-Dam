<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\ChronicCondition;
use App\Repositories\ChronicConditionRepository;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class ChronicConditionService
{
    public function __construct(protected ChronicConditionRepository $itemRepository)
    {
    }

    public function getDataTable(): JsonResponse
    {
        $query = $this->itemRepository->getDataTableQuery();

        return DataTables::of($query)
            ->addColumn('checkbox', fn (ChronicCondition $item): string => tableCheckbox($item->id))
            ->editColumn('code', fn (ChronicCondition $item): string => e($item->code))
            ->editColumn('label', fn (ChronicCondition $item): string => e($item->label))
            ->addColumn('status', fn (ChronicCondition $item): string => tableStatus((bool) $item->is_active))
            ->addColumn('action', fn (ChronicCondition $item): string => tableAction($item->id, true, true))
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): ChronicCondition
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $this->itemRepository->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ChronicCondition $condition, array $data): bool
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $this->itemRepository->update($condition, $data);
    }

    public function delete(ChronicCondition $condition): bool
    {
        return $this->itemRepository->delete($condition);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->itemRepository->deleteMultiple($ids);
    }
}
