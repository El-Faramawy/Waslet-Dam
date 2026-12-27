<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\BankNotification;
use App\Models\BloodBank;
use App\Repositories\BankNotificationRepository;
use App\Repositories\BookingRepository;
use App\Repositories\ContactMessageRepository;
use App\Services\BloodBank\BankPortalViewService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.admin.sidebar', function (ViewContract $view): void {
            $messageRepository = app(ContactMessageRepository::class);
            $view->with('unreadMessagesCount', $messageRepository->countUnread());
        });

        View::composer('layouts.bank.app', function (ViewContract $view): void {
            $currentBank = bank()->user();
            if (! $currentBank instanceof BloodBank) {
                $view->with([
                    'bankUnreadCount' => 0,
                    'bankPendingCount' => 0,
                    'bankRecentNotifs' => collect(),
                    'bankCoverageLabel' => 'المحافظة',
                    'shellBank' => null,
                ]);

                return;
            }

            $currentBank->loadMissing(['city', 'coveredCities']);
            $notifRepo = app(BankNotificationRepository::class);
            $bookingRepo = app(BookingRepository::class);
            $viewService = app(BankPortalViewService::class);
            $recentNotifs = $notifRepo->getLatestForBank($currentBank->id, 8)
                ->map(fn (BankNotification $notif): array => $viewService->formatNotification($notif));

            $view->with([
                'bankUnreadCount' => $notifRepo->countUnread($currentBank->id),
                'bankPendingCount' => $bookingRepo->countPendingByBank($currentBank->id),
                'bankRecentNotifs' => $recentNotifs,
                'bankCoverageLabel' => $viewService->formatCoverageLabel($currentBank),
                'shellBank' => $currentBank,
            ]);
        });
    }
}
