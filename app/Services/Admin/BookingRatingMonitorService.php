<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\BookingRating;
use App\Repositories\BookingRatingRepository;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class BookingRatingMonitorService
{
    public function __construct(protected BookingRatingRepository $ratingRepository)
    {
    }

    public function getDataTable(): JsonResponse
    {
        $query = $this->ratingRepository->getAdminDataTableQuery();

        return DataTables::of($query)
            ->addColumn('booking_code', fn (BookingRating $rating): string => e($rating->booking?->code ?? '-'))
            ->addColumn('bank_name', fn (BookingRating $rating): string => e($rating->booking?->bloodBank?->name ?? '-'))
            ->addColumn('rater_label', fn (BookingRating $rating): string => $this->formatRater($rating->rater_type))
            ->addColumn('stars', fn (BookingRating $rating): string => $this->formatStars($rating))
            ->addColumn('comment_view', fn (BookingRating $rating): string => $this->formatComment($rating))
            ->addColumn('visibility', fn (BookingRating $rating): string => $this->formatVisibility($rating))
            ->addColumn(
                'created_formatted',
                fn (BookingRating $rating): string => $rating->created_at?->format('Y-m-d H:i') ?? '-'
            )
            ->escapeColumns([])
            ->make(true);
    }

    protected function isRevealed(BookingRating $rating): bool
    {
        $completedAt = $rating->booking?->completed_at;
        if ($completedAt === null) {
            return false;
        }

        return $completedAt->lte(Carbon::now()->subHours(24));
    }

    protected function formatRater(string $raterType): string
    {
        if ($raterType === 'bank') {
            return '<span class="badge badge-info px-2 py-1">بنك دم -> عميل</span>';
        }

        return '<span class="badge badge-primary px-2 py-1">عميل -> بنك دم</span>';
    }

    protected function formatStars(BookingRating $rating): string
    {
        if (! $this->isRevealed($rating)) {
            return '<span class="text-muted">مخفي</span>';
        }

        return '<strong class="text-warning">' . $rating->score . ' / 5 ★</strong>';
    }

    protected function formatComment(BookingRating $rating): string
    {
        if (! $this->isRevealed($rating)) {
            return '<span class="text-muted">محجوب حتى اكتمال 24 ساعة</span>';
        }

        return $rating->comment ? e($rating->comment) : '-';
    }

    protected function formatVisibility(BookingRating $rating): string
    {
        if ($this->isRevealed($rating)) {
            return '<span class="badge badge-success px-2 py-1">مكشوف</span>';
        }

        return '<span class="badge badge-warning px-2 py-1">قيد الانتظار (24 ساعة)</span>';
    }
}
