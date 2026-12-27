<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\AdminRepository;
use App\Repositories\BloodBankRepository;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRatingRepository;
use App\Repositories\BookingRepository;
use App\Repositories\ChronicConditionRepository;
use App\Repositories\CityRepository;
use App\Repositories\ContactMessageRepository;

class DashboardService
{
    public function __construct(
        protected AdminRepository $adminRepository,
        protected BloodBankRepository $bankRepository,
        protected BloodProductRepository $productRepository,
        protected BloodStockRepository $stockRepository,
        protected BookingRepository $bookingRepository,
        protected BookingRatingRepository $ratingRepository,
        protected ChronicConditionRepository $conditionRepository,
        protected CityRepository $cityRepository,
        protected ContactMessageRepository $messageRepository
    ) {
    }

    /**
     * Compile statistics for admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        return [
            'total_admins' => $this->adminRepository->countAll(),
            'total_cities' => $this->cityRepository->countAll(),
            'total_banks' => $this->bankRepository->countAll(),
            'active_banks' => $this->bankRepository->countAll(true),
            'total_units' => $this->stockRepository->sumAllUnits(),
            'total_products' => $this->productRepository->countAll(),
            'total_conditions' => $this->conditionRepository->countAll(),
            'total_bookings' => $this->bookingRepository->countAll(),
            'total_ratings' => $this->ratingRepository->countAll(),
            'total_messages' => $this->messageRepository->countAll(),
            'unread_messages' => $this->messageRepository->countUnread(),
            'recent_messages' => $this->messageRepository->getRecentUnread(5),
        ];
    }
}
