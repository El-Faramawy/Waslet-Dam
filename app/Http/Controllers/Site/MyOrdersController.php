<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Order\LookupOrderCodeRequest;
use App\Models\Patient;
use App\Services\Notification\LiveSignalService;
use App\Services\Patient\CustomerOrdersService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyOrdersController extends SiteBaseController
{
    public function __construct(
        protected CustomerOrdersService $ordersService,
        protected LiveSignalService $signalService
    ) {
    }

    public function index(Request $request): View
    {
        $currentUser = patient()->user();
        $activePatient = $currentUser instanceof Patient ? $currentUser : null;
        $reqCodes = $this->sessionCodes($request, 'guest_request_codes');
        $bookCodes = $this->sessionCodes($request, 'guest_booking_codes');

        $summary = $this->ordersService->getOrdersSummary($activePatient, $reqCodes, $bookCodes);
        $initialVersion = $this->signalService->ordersVersion($activePatient?->id, $reqCodes, $bookCodes);

        return view('Site.orders', [
            'currentPatient' => $activePatient,
            'summary' => $summary,
            'initialVersion' => $initialVersion,
            'sessionReqCodes' => $reqCodes,
            'sessionBookCodes' => $bookCodes,
        ]);
    }

    public function live(Request $request): JsonResponse
    {
        $currentUser = patient()->user();
        $activePatient = $currentUser instanceof Patient ? $currentUser : null;
        $reqCodes = $this->mergeQueryCodes($request, 'guest_request_codes', 'req_codes');
        $bookCodes = $this->mergeQueryCodes($request, 'guest_booking_codes', 'book_codes');

        if ($activePatient === null && $reqCodes === [] && $bookCodes === []) {
            return response()->json([
                'data' => ['changed' => false, 'v' => 'empty', 'has_orders' => false],
                'message' => 'ok',
            ]);
        }

        $currentVer = $this->signalService->ordersVersion($activePatient?->id, $reqCodes, $bookCodes);
        $clientVer = (string) $request->query('v', '');
        if ($clientVer !== '' && $clientVer === $currentVer) {
            return response()->json([
                'data' => ['changed' => false, 'v' => $currentVer, 'has_orders' => true],
                'message' => 'ok',
            ]);
        }

        $summary = $this->ordersService->getOrdersSummary($activePatient, $reqCodes, $bookCodes);

        return response()->json([
            'data' => array_merge($summary, [
                'changed' => true,
                'v' => $currentVer,
                'has_orders' => true,
            ]),
            'message' => 'ok',
        ]);
    }

    public function lookup(LookupOrderCodeRequest $request): JsonResponse
    {
        $found = $this->ordersService->findByCode((string) $request->validated('code'));
        if ($found === null) {
            return response()->json([
                'data' => null,
                'message' => 'لم يتم العثور على طلب أو حجز بهذا الكود.',
            ], 404);
        }

        $sessionKey = $found['type'] === 'booking' ? 'guest_booking_codes' : 'guest_request_codes';
        $codes = $this->sessionCodes($request, $sessionKey);
        $codes[] = $found['code'];
        $request->session()->put($sessionKey, array_values(array_unique($codes)));

        return response()->json([
            'data' => $found,
            'message' => 'تمت إضافة الطلب #' . $found['code'] . ' إلى قائمة متابعتك.',
        ]);
    }

    /**
     * @return array<int, string>
     */
    protected function sessionCodes(Request $request, string $key): array
    {
        $raw = (array) $request->session()->get($key, []);

        return array_values(array_unique(array_filter(array_map('strval', $raw))));
    }

    /**
     * @return array<int, string>
     */
    protected function mergeQueryCodes(Request $request, string $sessionKey, string $queryKey): array
    {
        $session = $this->sessionCodes($request, $sessionKey);
        $extraRaw = (string) $request->query($queryKey, '');
        if ($extraRaw === '') {
            return $session;
        }

        $extra = array_filter(array_map(
            fn (string $code): string => strtoupper(trim($code)),
            explode(',', $extraRaw)
        ));

        return array_values(array_unique(array_slice(array_merge($session, $extra), 0, 25)));
    }
}
