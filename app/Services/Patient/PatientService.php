<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Models\Booking;
use App\Models\Patient;
use App\Models\PatientDocument;
use App\Repositories\BloodRequestRepository;
use App\Repositories\BookingRepository;
use App\Repositories\PatientRepository;
use Illuminate\Http\UploadedFile;

class PatientService
{
    public function __construct(
        protected PatientRepository $patientRepository,
        protected BookingRepository $bookingRepository,
        protected BloodRequestRepository $requestRepository,
        protected DocumentDeduplicationService $dedupService
    ) {
    }

    /**
     * @param  array<int, string>  $sessionCodes
     * @return array<string, mixed>
     */
    public function getAccountOverview(Patient $patient, array $sessionCodes = []): array
    {
        $loadedPatient = $this->patientRepository->findById($patient->id) ?? $patient;
        $bookings = $this->bookingRepository->getByPatient($loadedPatient->id)
            ->map(fn (Booking $booking): array => $this->formatPatientBooking($booking));

        return [
            'patient' => $loadedPatient,
            'bookings' => $bookings,
            'requests' => $this->requestRepository->getByPatientOrCodes($loadedPatient->id, $sessionCodes),
            'selected_conditions' => $loadedPatient->chronicConditions->pluck('id')->all(),
            'default_product_ids' => $loadedPatient->default_product_ids ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatPatientBooking(Booking $booking): array
    {
        $ratingState = 'none';
        $peerScore = 0;

        if ($booking->status === 'done' && $booking->completed_at !== null) {
            $unlockAt = $booking->completed_at->copy()->addHours(24);
            $myRating = $booking->ratings->firstWhere('rater_type', 'patient');
            $peerRating = $booking->ratings->firstWhere('rater_type', 'bank');
            $ratingState = now()->lt($unlockAt)
                ? ($myRating === null ? 'can_rate' : 'locked')
                : ($peerRating !== null ? 'revealed' : 'closed');
            $peerScore = (int) ($peerRating?->score ?? 0);
        }

        return [
            'booking' => $booking,
            'rating_state' => $ratingState,
            'peer_score' => $peerScore,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Patient $patient, array $data): bool
    {
        $conditionIds = $data['chronic_condition_ids'] ?? [];
        $productIds = $data['default_product_ids'] ?? [];
        unset($data['chronic_condition_ids']);

        $data['default_product_ids'] = array_values(array_map('intval', $productIds));

        $updated = $this->patientRepository->update($patient, $data);
        $this->patientRepository->syncConditions($patient, array_values(array_map('intval', $conditionIds)));

        return $updated;
    }

    public function uploadDocument(Patient $patient, string $slot, UploadedFile $file): PatientDocument
    {
        $document = $this->dedupService->storeOrReuse($file);
        $column = $slot === 'report' ? 'report_document_id' : 'id_document_id';

        $this->patientRepository->update($patient, [$column => $document->id]);

        return $document;
    }

    public function removeDocument(Patient $patient, string $slot): bool
    {
        $column = $slot === 'report' ? 'report_document_id' : 'id_document_id';

        return $this->patientRepository->update($patient, [$column => null]);
    }
}
