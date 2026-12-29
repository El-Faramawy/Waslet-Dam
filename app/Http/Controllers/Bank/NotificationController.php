<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Models\BloodBank;
use App\Services\BloodBank\BankPortalViewService;
use App\Services\Notification\LiveSignalService;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends BankBaseController
{
    public function __construct(
        protected NotificationService $notifService,
        protected BankPortalViewService $viewService,
        protected LiveSignalService $signalService
    ) {
    }

    public function index(Request $request): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $filter = (string) $request->query('filter', 'all');
        $notifications = $this->notifService->getBankNotifications($currentBank->id, $filter);
        $notifItems = $this->viewService->formatNotificationsPage($currentBank, $notifications->getCollection());
        $unreadCount = $this->notifService->countUnread($currentBank->id);

        return view('Bank.notifications', compact('currentBank', 'notifications', 'notifItems', 'filter', 'unreadCount'));
    }

    public function markRead(int $notification): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->notifService->markRead($currentBank->id, $notification);
        $this->signalService->touchBank($currentBank->id);

        return response()->json([
            'data' => ['unread_count' => $this->notifService->countUnread($currentBank->id)],
            'message' => 'تم تحديد الإشعار كمقروء.',
        ]);
    }

    public function markAllRead(): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->notifService->markAllRead($currentBank->id);
        $this->signalService->touchBank($currentBank->id);

        return response()->json([
            'data' => ['unread_count' => 0],
            'message' => 'تم تحديد جميع الإشعارات كمقروءة.',
        ]);
    }
}
