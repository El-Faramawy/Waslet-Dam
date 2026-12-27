<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BookingRating;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BookingRatingRepository
{
    public function __construct(protected BookingRating $model)
    {
    }

    public function countAll(): int
    {
        return $this->model->newQuery()->count();
    }

    /**
     * @return array{average: float, count: int}
     */
    public function getOverallRevealedSummary(): array
    {
        $cutoff = Carbon::now()->subHours(24);
        $row = $this->model->newQuery()
            ->selectRaw('AVG(booking_ratings.score) as avg_score, COUNT(*) as cnt')
            ->join('bookings', 'bookings.id', '=', 'booking_ratings.booking_id')
            ->where('bookings.status', 'done')
            ->where('bookings.completed_at', '<=', $cutoff)
            ->first();

        $count = (int) ($row->cnt ?? 0);
        if ($count === 0) {
            return ['average' => 0.0, 'count' => 0];
        }

        return [
            'average' => round((float) $row->avg_score, 1),
            'count' => $count,
        ];
    }

    public function getAdminDataTableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with(['booking.bloodBank', 'booking.patient'])
            ->latest('id');
    }

    public function findByBookingAndRater(int $bookingId, string $raterType): ?BookingRating
    {
        return $this->model->newQuery()
            ->where('booking_id', $bookingId)
            ->where('rater_type', $raterType)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BookingRating
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @return Collection<int, BookingRating>
     */
    public function getRevealedForBank(int $bankId): Collection
    {
        $cutoff = Carbon::now()->subHours(24);

        return $this->model->newQuery()
            ->where('rater_type', 'patient')
            ->whereHas('booking', function (Builder $query) use ($bankId, $cutoff): void {
                $query->where('blood_bank_id', $bankId)
                    ->where('status', 'done')
                    ->where('completed_at', '<=', $cutoff);
            })
            ->get();
    }

    /**
     * @return array{average: float, count: int}
     */
    public function getRevealedSummaryForBank(int $bankId): array
    {
        $ratings = $this->getRevealedForBank($bankId);
        $count = $ratings->count();

        if ($count === 0) {
            return ['average' => 0.0, 'count' => 0];
        }

        return [
            'average' => round((float) $ratings->avg('score'), 1),
            'count' => $count,
        ];
    }

    /**
     * Batch-fetch revealed rating summaries for multiple banks to avoid N+1 queries.
     *
     * @param  array<int, int>  $bankIds
     * @return array<int, array{average: float, count: int}>
     */
    public function getRevealedSummariesForBanks(array $bankIds): array
    {
        if ($bankIds === []) {
            return [];
        }

        $cutoff = Carbon::now()->subHours(24);
        $rows = $this->model->newQuery()
            ->selectRaw('bookings.blood_bank_id as bank_id, AVG(booking_ratings.score) as avg_score, COUNT(*) as cnt')
            ->join('bookings', 'bookings.id', '=', 'booking_ratings.booking_id')
            ->where('booking_ratings.rater_type', 'patient')
            ->where('bookings.status', 'done')
            ->where('bookings.completed_at', '<=', $cutoff)
            ->whereIn('bookings.blood_bank_id', $bankIds)
            ->groupBy('bookings.blood_bank_id')
            ->get();

        $summaries = [];
        foreach ($rows as $row) {
            $summaries[(int) $row->bank_id] = [
                'average' => round((float) $row->avg_score, 1),
                'count' => (int) $row->cnt,
            ];
        }

        return $summaries;
    }
}
