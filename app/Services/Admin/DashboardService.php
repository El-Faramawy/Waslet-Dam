<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\AdminRepository;
use App\Repositories\BloodRequestRepository;
use App\Repositories\BookingRatingRepository;
use App\Repositories\BookingRepository;
use App\Repositories\ContactMessageRepository;
use App\Repositories\PatientRepository;

class DashboardService
{
    public function __construct(
        protected DashboardInventoryService $inventoryService,
        protected AdminRepository $adminRepo,
        protected BloodRequestRepository $requestRepo,
        protected BookingRepository $bookingRepo,
        protected BookingRatingRepository $ratingRepo,
        protected ContactMessageRepository $messageRepo,
        protected PatientRepository $patientRepo
    ) {
    }

    /**
     * Compile comprehensive statistics and chart datasets for the admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        $bookingSummary = $this->bookingRepo->getPlatformSummary();
        $ratingSummary = $this->ratingRepo->getOverallRevealedSummary();

        return array_merge($this->inventoryService->getInventoryStats(), [
            'total_admins' => $this->adminRepo->countAll(),
            'total_patients' => $this->patientRepo->countAll(),
            'open_requests' => $this->requestRepo->countOpen(),
            'total_bookings' => $bookingSummary['total'],
            'booking_summary' => $bookingSummary,
            'total_ratings' => $this->ratingRepo->countAll(),
            'rating_summary' => $ratingSummary,
            'total_messages' => $this->messageRepo->countAll(),
            'unread_messages' => $this->messageRepo->countUnread(),
            'recent_bookings' => $this->bookingRepo->getRecent(6),
            'recent_messages' => $this->messageRepo->getRecentUnread(5),
        ]);
    }
}
