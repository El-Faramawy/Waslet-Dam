<?php

declare(strict_types=1);

namespace App\Services\BloodRequest;

use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Models\BloodRequestOffer;
use App\Models\Booking;
use App\Models\Patient;
use App\Repositories\BloodRequestRepository;
use App\Services\Patient\DocumentDeduplicationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BroadcastRequestService
{
    public function __construct(
        protected RequestMatcherService $matcherService,
        protected OfferAcceptanceService $acceptanceService,
        protected BloodRequestRepository $requestRepository,
        protected DocumentDeduplicationService $dedupService
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{request: BloodRequest, matched_count: int}
     */
    public function createRequest(
        array $payload,
        ?Patient $patient,
        ?UploadedFile $letterFile,
        ?UploadedFile $idFile
    ): array {
        $items = (array) $payload['items'];
        $coords = $this->extractCoords($payload);
        $eligibleBanks = $this->matcherService->findEligibleBanks(
            $items,
            $coords['city_id'],
            $coords['lat'],
            $coords['lng']
        );

        $bloodRequest = DB::transaction(
            fn (): BloodRequest => $this->persistRequest(
                $payload,
                $patient,
                $letterFile,
                $idFile,
                $items,
                $coords,
                $eligibleBanks
            )
        );

        return [
            'request' => $bloodRequest,
            'matched_count' => $eligibleBanks->count(),
        ];
    }

    /**
     * @param  array<int, string>  $sessionCodes
     * @param  array<int|string, int>  $selectedOptions
     */
    public function selectOffer(
        BloodRequestOffer $offer,
        ?Patient $patient,
        array $sessionCodes,
        array $selectedOptions = []
    ): Booking {
        return $this->acceptanceService->acceptOffer($offer, $patient, $sessionCodes, $selectedOptions);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{city_id: int|null, lat: float|null, lng: float|null}
     */
    protected function extractCoords(array $payload): array
    {
        return [
            'city_id' => isset($payload['city_id']) ? (int) $payload['city_id'] : null,
            'lat' => isset($payload['lat']) && is_numeric($payload['lat']) ? (float) $payload['lat'] : null,
            'lng' => isset($payload['lng']) && is_numeric($payload['lng']) ? (float) $payload['lng'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, array<string, mixed>>  $items
     * @param  array{city_id: int|null, lat: float|null, lng: float|null}  $coords
     * @param  Collection<int, BloodBank>  $eligibleBanks
     */
    protected function persistRequest(
        array $payload,
        ?Patient $patient,
        ?UploadedFile $letterFile,
        ?UploadedFile $idFile,
        array $items,
        array $coords,
        Collection $eligibleBanks
    ): BloodRequest {
        $letterDocId = $this->dedupService->resolveForPatient($letterFile, $patient, 'report');
        $idDocId = $this->dedupService->resolveForPatient($idFile, $patient, 'id');
        $hasGps = $coords['lat'] !== null && $coords['lng'] !== null;

        $created = $this->requestRepository->create([
            'code' => 'REQ-' . random_int(10000, 99999),
            'patient_id' => $patient?->id,
            'city_id' => $coords['city_id'],
            'patient_name' => (string) $payload['patient_name'],
            'phone' => (string) $payload['phone'],
            'hospital' => $payload['hospital'] ?? null,
            'lat' => $coords['lat'],
            'lng' => $coords['lng'],
            'location_label' => $payload['location_label'] ?? null,
            'location_source' => $hasGps ? 'gps' : 'gov',
            'urgency' => (string) ($payload['urgency'] ?? 'normal'),
            'status' => 'open',
            'letter_document_id' => $letterDocId,
            'id_document_id' => $idDocId,
        ]);

        $this->requestRepository->createItems($created, $items);
        $this->matcherService->notifyEligibleBanks($eligibleBanks, $created);

        return $created;
    }
}
