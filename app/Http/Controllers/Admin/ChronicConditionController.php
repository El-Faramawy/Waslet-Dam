<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ChronicCondition\StoreChronicConditionRequest;
use App\Http\Requests\Admin\ChronicCondition\UpdateChronicConditionRequest;
use App\Http\Requests\Admin\Common\MultiDeleteRequest;
use App\Models\ChronicCondition;
use App\Services\Catalog\ChronicConditionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChronicConditionController extends AdminBaseController
{
    public function __construct(protected ChronicConditionService $itemService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            return $this->itemService->getDataTable();
        }

        return view('Admin.ChronicCondition.index');
    }

    public function create(): View
    {
        return view('Admin.ChronicCondition.parts.create');
    }

    public function store(StoreChronicConditionRequest $request): JsonResponse
    {
        $this->itemService->store($request->validated());

        return response()->json(['message' => __('messages.general.created_success')]);
    }

    public function edit(ChronicCondition $chronicCondition): View
    {
        return view('Admin.ChronicCondition.parts.edit', ['condition' => $chronicCondition]);
    }

    public function update(UpdateChronicConditionRequest $request, ChronicCondition $chronicCondition): JsonResponse
    {
        $this->itemService->update($chronicCondition, $request->validated());

        return response()->json(['message' => __('messages.general.updated_success')]);
    }

    public function destroy(ChronicCondition $chronicCondition): JsonResponse
    {
        $this->itemService->delete($chronicCondition);

        return response()->json(['message' => __('messages.general.deleted_success')]);
    }

    public function multiDelete(MultiDeleteRequest $request): JsonResponse
    {
        $this->itemService->deleteMultiple($request->validated('ids'));

        return response()->json(['message' => __('messages.general.deleted_success')]);
    }
}
