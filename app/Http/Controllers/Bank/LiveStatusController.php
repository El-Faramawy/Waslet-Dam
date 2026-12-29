<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Models\BankNotification;
use App\Models\BloodBank;
use App\Repositories\BankNotificationRepository;
use App\Repositories\BookingRepository;
use App\Services\BloodBank\BankOperationsService;
use App\Services\BloodBank\BankPortalViewService;
use App\Services\Notification\LiveSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveStatusController extends BankBaseController
{
    public function __construct(
        protected BankOperationsService $opsService,
        protected BookingRepository $bookingRepo,
        protected BankNotificationRepository $notifRepo,
        protected BankPortalViewService $viewService,
        protected LiveSignalService $signalService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $currentVer = $this->signalService->bankVersion($currentBank->id);
        $clientVer = (string) $request->query('v', '');
        if ($clientVer !== '' && $clientVer === $currentVer) {
            return response()->json([
                'data' => ['changed' => false, 'v' => $currentVer],
                'message' => 'ok',
            ]);
        }

        $incoming = $this->opsService->getIncomingRequests($currentBank)
            ->filter(fn (array $entry): bool => $entry['state_key'] !== 'declined');
        $recentNotifs = $this->notifRepo->getLatestForBank($currentBank->id, 8)
            ->map(fn (BankNotification $notif): array => $this->viewService->formatNotification($notif))
            ->values();
        $latest = $recentNotifs->first();

        return response()->json([
            'data' => [
                'changed' => true,
                'v' => $currentVer,
                'incoming_count' => $incoming->count(),
                'open_request_ids' => $incoming->map(fn (array $entry): int => (int) $entry['request']->id)
                    ->sort()
                    ->values()
                    ->all(),
                'pending_bookings_count' => $this->bookingRepo->countPendingByBank($currentBank->id),
                'active_bookings_count' => $this->bookingRepo->countActiveByBank($currentBank->id),
                'unread_notifications_count' => $this->notifRepo->countUnread($currentBank->id),
                'latest_notification_id' => (int) ($latest['id'] ?? 0),
                'latest_notification' => $latest,
                'recent_notifications' => $recentNotifs->all(),
            ],
            'message' => 'ok',
        ]);
    }
}
