<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Contact\StoreContactMessageRequest;
use App\Repositories\CityRepository;
use App\Services\Contact\ContactService;
use App\Services\Contact\DTO\ContactMessageDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ContactController extends SiteBaseController
{
    public function __construct(
        protected ContactService $contactService,
        protected CityRepository $cityRepository
    ) {
    }

    public function index(): View
    {
        $cities = $this->cityRepository->getAllActive();
        $currentUser = patient()->user();

        return view('Site.contact', compact('cities', 'currentUser'));
    }

    public function store(StoreContactMessageRequest $request): JsonResponse
    {
        $messageDto = ContactMessageDTO::fromRequest($request);
        $message = $this->contactService->sendMessage($messageDto);

        return response()->json([
            'data' => ['code' => $message->code],
            'message' => __('messages.contact.sent_success'),
        ]);
    }
}
