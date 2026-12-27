<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Rating\StoreRatingRequest;
use App\Models\Booking;
use App\Models\Patient;
use App\Services\Rating\BlindRatingService;
use Illuminate\Http\JsonResponse;

class RatingController extends SiteBaseController
{
    public function __construct(protected BlindRatingService $ratingService)
    {
    }

    public function store(StoreRatingRequest $request, Booking $booking): JsonResponse
    {
        $currentUser = patient()->user();
        abort_unless($currentUser instanceof Patient && $booking->patient_id === $currentUser->id, 403);

        $validated = $request->validated();
        $this->ratingService->submit(
            $booking,
            'patient',
            $currentUser->id,
            (int) $validated['score'],
            $validated['comment'] ?? null
        );

        return response()->json([
            'data' => null,
            'message' => 'تم حفظ تقييمك السري وسيظهر بعد 24 ساعة من التسليم.',
        ]);
    }
}
