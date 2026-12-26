<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\AdminRepository;
use App\Repositories\CityRepository;
use App\Repositories\ContactMessageRepository;

class DashboardService
{
    public function __construct(
        protected AdminRepository $adminRepository,
        protected CityRepository $cityRepository,
        protected ContactMessageRepository $contactMessageRepository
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
            'total_messages' => $this->contactMessageRepository->countAll(),
            'recent_messages' => $this->contactMessageRepository->getRecentUnread(5),
        ];
    }
}
