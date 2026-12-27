<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Repositories\BankNotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class NotificationService
{
    public function __construct(protected BankNotificationRepository $notifRepository)
    {
    }

    public function getBankNotifications(int $bankId, string $filter = 'all'): LengthAwarePaginator
    {
        return $this->notifRepository->paginateForBank($bankId, $filter, 20);
    }

    public function markRead(int $bankId, int $notificationId): bool
    {
        $notification = $this->notifRepository->findForBank($notificationId, $bankId);
        if ($notification === null) {
            return false;
        }

        return $this->notifRepository->markRead($notification);
    }

    public function markAllRead(int $bankId): int
    {
        return $this->notifRepository->markAllRead($bankId);
    }

    public function countUnread(int $bankId): int
    {
        return $this->notifRepository->countUnread($bankId);
    }
}
