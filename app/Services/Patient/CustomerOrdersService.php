<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Models\BloodRequest;
use App\Models\Booking;
use App\Models\Patient;
use App\Repositories\BloodRequestRepository;
use App\Repositories\BookingRepository;

class CustomerOrdersService
{
    public function __construct(
        protected BloodRequestRepository $requestRepo,
        protected BookingRepository $bookingRepo
    ) {
    }

    /**
     * @param  array<int, string>  $reqCodes
     * @param  array<int, string>  $bookCodes
     * @return array<string, mixed>
     */
    public function getOrdersSummary(?Patient $patient, array $reqCodes, array $bookCodes): array
    {
        $patientId = $patient?->id;
        $requests = ($patientId !== null || $reqCodes !== [])
            ? $this->requestRepo->getByPatientOrCodes($patientId, $reqCodes)
            : collect();
        $bookings = $this->bookingRepo->getByPatientOrCodes($patientId, $bookCodes);

        $formattedReqs = $requests->map(fn (BloodRequest $req): array => $this->formatRequest($req))->values()->all();
        $formattedBooks = $bookings->map(fn (Booking $booking): array => $this->formatBooking($booking))->values()->all();

        $openReqCount = count(array_filter($formattedReqs, fn (array $reqRow): bool => $reqRow['status'] === 'open'));
        $activeBookCount = count(array_filter(
            $formattedBooks,
            fn (array $bookRow): bool => in_array($bookRow['status'], ['pending', 'accepted'], true)
        ));
        $offersTotal = array_sum(array_map(
            fn (array $reqRow): int => $reqRow['status'] === 'open' ? (int) $reqRow['offers_count'] : 0,
            $formattedReqs
        ));

        return [
            'requests' => $formattedReqs,
            'bookings' => $formattedBooks,
            'active_count' => $openReqCount + $activeBookCount,
            'offers_total' => $offersTotal,
        ];
    }

    /**
     * @return array{type: string, code: string}|null
     */
    public function findByCode(string $rawCode): ?array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return null;
        }

        $bloodRequest = $this->requestRepo->findByCode($code);
        if ($bloodRequest !== null) {
            return ['type' => 'request', 'code' => $bloodRequest->code];
        }

        $booking = $this->bookingRepo->findByCode($code);
        if ($booking !== null) {
            return ['type' => 'booking', 'code' => $booking->code];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRequest(BloodRequest $req): array
    {
        $parts = [];
        foreach ($req->items as $item) {
            $parts[] = $item->bags . '× ' . ($item->bloodProduct?->short_label ?? 'مشتق') . ' ' . $item->blood_type;
        }
        $offeredCount = $req->offers->where('status', 'offered')->count();

        return [
            'code' => $req->code,
            'status' => $req->status,
            'status_label' => match ($req->status) {
                'open' => 'مفتوح للعروض',
                'matched' => 'تم اختيار عرض',
                'cancelled' => 'ملغي',
                default => (string) $req->status,
            },
            'status_class' => match ($req->status) {
                'open' => 'bg-warning text-dark',
                'matched' => 'bg-success text-white',
                'cancelled' => 'bg-danger text-white',
                default => 'bg-secondary text-white',
            },
            'urgency' => $req->urgency,
            'city' => $req->city?->name ?? 'موقع GPS',
            'items_text' => implode('، ', $parts),
            'offers_count' => $offeredCount,
            'booking_code' => $req->booking?->code,
            'created_at' => $req->created_at?->format('Y-m-d H:i') ?? '-',
            'track_url' => route('site.request', ['code' => $req->code]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatBooking(Booking $booking): array
    {
        $parts = [];
        foreach ($booking->items as $item) {
            $parts[] = $item->bags . '× ' . ($item->bloodProduct?->short_label ?? 'مشتق') . ' ' . $item->blood_type;
        }

        $bank = $booking->bloodBank;
        $bankName = $bank?->name ?? 'بنك الدم';
        $bankCity = $bank?->city?->name ?? '-';
        $lat = $bank?->lat ?? $bank?->city?->lat;
        $lng = $bank?->lng ?? $bank?->city?->lng;
        $mapUrl = ($lat !== null && $lng !== null)
            ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng
            : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($bankName . ' ' . $bankCity);

        return [
            'code' => $booking->code,
            'source' => $booking->source,
            'status' => $booking->status,
            'status_label' => match ($booking->status) {
                'pending' => 'قيد انتظار مراجعة البنك',
                'accepted' => 'مقبول — جاهز للاستلام',
                'done' => 'تم التسليم بنجاح',
                'cancelled' => 'ملغي',
                default => (string) $booking->status,
            },
            'status_class' => match ($booking->status) {
                'pending' => 'bg-warning text-dark',
                'accepted' => 'bg-info text-white',
                'done' => 'bg-success text-white',
                'cancelled' => 'bg-danger text-white',
                default => 'bg-secondary text-white',
            },
            'bank_name' => $bankName,
            'bank_city' => $bankCity,
            'bank_address' => (string) ($bank?->address ?? ''),
            'bank_hours' => (string) ($bank?->hours ?? ''),
            'bank_phone' => (string) ($bank?->phone ?? ''),
            'bank_verified' => (bool) ($bank?->is_verified ?? false),
            'bank_map_url' => $mapUrl,
            'items_text' => implode('، ', $parts),
            'total_bags' => (int) $booking->total_bags,
            'donors_required' => (int) $booking->donors_required,
            'total_amount' => (int) $booking->total_amount,
            'created_at' => $booking->created_at?->format('Y-m-d H:i') ?? '-',
        ];
    }
}
