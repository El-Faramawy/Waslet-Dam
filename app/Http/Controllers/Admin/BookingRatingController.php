<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\Admin\BookingRatingMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingRatingController extends AdminBaseController
{
    public function __construct(protected BookingRatingMonitorService $ratingService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            return $this->ratingService->getDataTable();
        }

        return view('Admin.BookingRating.index');
    }
}
