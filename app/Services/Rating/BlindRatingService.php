<?php

declare(strict_types=1);

namespace App\Services\Rating;

use App\Exceptions\BusinessException;
use App\Models\Booking;
use App\Models\BookingRating;
use App\Repositories\BookingRatingRepository;
use Carbon\Carbon;

class BlindRatingService
{
    public function __construct(protected BookingRatingRepository $ratingRepository)
    {
    }

    /**
     * Compute 24-hour blind rating visibility state for either viewer ('patient' or 'bank').
     *
     * @return array<string, mixed>
     */
    public function getRatingState(Booking $booking, string $viewerType): array
    {
        $completedAt = $booking->completed_at;
        $isDone = $booking->status === 'done' && $completedAt !== null;
        $unlockAt = $isDone ? $completedAt->copy()->addHours(24) : null;
        $isRevealed = $unlockAt !== null && Carbon::now()->gte($unlockAt);
        $windowOpen = $unlockAt !== null && Carbon::now()->lt($unlockAt);

        $peerType = $viewerType === 'bank' ? 'patient' : 'bank';
        $myRating = $booking->ratings->firstWhere('rater_type', $viewerType);
        $peerRating = $booking->ratings->firstWhere('rater_type', $peerType);

        return [
            'is_done' => $isDone,
            'is_revealed' => $isRevealed,
            'window_open' => $windowOpen,
            'can_rate' => $windowOpen && $myRating === null,
            'unlock_at' => $unlockAt?->toIso8601String(),
            'my_rating' => $myRating,
            'peer_rating' => $isRevealed ? $peerRating : null,
            'peer_has_rated' => $peerRating !== null,
        ];
    }

    public function submit(
        Booking $booking,
        string $raterType,
        ?int $raterId,
        int $score,
        ?string $comment
    ): BookingRating {
        if ($booking->status !== 'done' || $booking->completed_at === null) {
            throw new BusinessException('يمكن التقييم فقط بعد اكتمال تسليم الحجز.', 422);
        }

        if (Carbon::now()->gte($booking->completed_at->copy()->addHours(24))) {
            throw new BusinessException('انتهت مهلة التقييم (24 ساعة من إتمام الطلب).', 422);
        }

        $existing = $this->ratingRepository->findByBookingAndRater($booking->id, $raterType);
        if ($existing !== null) {
            throw new BusinessException('تم تسجيل تقييمك لهذا الحجز مسبقاً.', 422);
        }

        return $this->ratingRepository->create([
            'booking_id' => $booking->id,
            'rater_type' => $raterType,
            'rater_id' => $raterId,
            'score' => $score,
            'comment' => $comment,
        ]);
    }
}
