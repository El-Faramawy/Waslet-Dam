<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Home\SearchBanksRequest;
use App\Repositories\BloodProductRepository;
use App\Repositories\CityRepository;
use App\Services\BloodBank\BloodBankSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class HomeController extends SiteBaseController
{
    public function __construct(
        protected BloodBankSearchService $searchService,
        protected BloodProductRepository $productRepository,
        protected CityRepository $cityRepository
    ) {
    }

    public function index(): View
    {
        $products = $this->productRepository->getAllActive();
        $cities = $this->cityRepository->getAllActive();
        $summary = $this->searchService->getHomeSummary();
        $bloodTypes = BloodBankSearchService::BLOOD_TYPES;

        return view('Site.index', compact('products', 'cities', 'summary', 'bloodTypes'));
    }

    public function searchBanks(SearchBanksRequest $request): JsonResponse
    {
        $results = $this->searchService->searchBanks($request->validated());

        return response()->json([
            'data' => [
                'count' => count($results),
                'results' => $results,
            ],
            'message' => 'تم تحميل نتائج البحث بنجاح.',
        ]);
    }
}
