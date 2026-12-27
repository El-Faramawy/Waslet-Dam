<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\BloodProduct\StoreBloodProductRequest;
use App\Http\Requests\Admin\BloodProduct\UpdateBloodProductRequest;
use App\Http\Requests\Admin\Common\MultiDeleteRequest;
use App\Models\BloodProduct;
use App\Services\Catalog\BloodProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodProductController extends AdminBaseController
{
    public function __construct(protected BloodProductService $productService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            return $this->productService->getDataTable();
        }

        return view('Admin.BloodProduct.index');
    }

    public function create(): View
    {
        return view('Admin.BloodProduct.parts.create');
    }

    public function store(StoreBloodProductRequest $request): JsonResponse
    {
        $this->productService->store($request->validated());

        return response()->json(['message' => __('messages.general.created_success')]);
    }

    public function edit(BloodProduct $bloodProduct): View
    {
        return view('Admin.BloodProduct.parts.edit', ['product' => $bloodProduct]);
    }

    public function update(UpdateBloodProductRequest $request, BloodProduct $bloodProduct): JsonResponse
    {
        $this->productService->update($bloodProduct, $request->validated());

        return response()->json(['message' => __('messages.general.updated_success')]);
    }

    public function destroy(BloodProduct $bloodProduct): JsonResponse
    {
        $this->productService->delete($bloodProduct);

        return response()->json(['message' => __('messages.general.deleted_success')]);
    }

    public function multiDelete(MultiDeleteRequest $request): JsonResponse
    {
        $this->productService->deleteMultiple($request->validated('ids'));

        return response()->json(['message' => __('messages.general.deleted_success')]);
    }
}
