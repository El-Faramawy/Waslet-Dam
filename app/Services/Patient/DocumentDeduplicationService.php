<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Models\Patient;
use App\Models\PatientDocument;
use App\Repositories\PatientDocumentRepository;
use App\Repositories\PatientRepository;
use Illuminate\Http\UploadedFile;

class DocumentDeduplicationService
{
    public function __construct(
        protected PatientDocumentRepository $docRepository,
        protected PatientRepository $patientRepository
    ) {
    }

    /**
     * Store uploaded document (persisting it on the patient's profile if logged in),
     * or reuse the patient's already-saved document for the given slot ('id' | 'report').
     */
    public function resolveForPatient(?UploadedFile $file, ?Patient $patient, string $slot): ?int
    {
        $column = $slot === 'report' ? 'report_document_id' : 'id_document_id';

        if ($file === null) {
            return $patient?->{$column};
        }

        $document = $this->storeOrReuse($file);
        if ($patient !== null) {
            $this->patientRepository->update($patient, [$column => $document->id]);
        }

        return $document->id;
    }

    /**
     * Store uploaded document once, reusing identical files via SHA-256 hash.
     */
    public function storeOrReuse(UploadedFile $file, string $folder = 'patient-documents'): PatientDocument
    {
        $realPath = $file->getRealPath();
        $hash = $realPath !== false ? (string) hash_file('sha256', $realPath) : '';

        if ($hash !== '') {
            $existing = $this->docRepository->findByHash($hash);
            if ($existing !== null) {
                $this->docRepository->incrementUses($existing);

                return $existing;
            }
        }

        $storedPath = (string) $file->store($folder, 'public');

        return $this->docRepository->create([
            'sha256_hash' => $hash !== '' ? $hash : hash('sha256', $storedPath . microtime(true)),
            'original_name' => $file->getClientOriginalName(),
            'path' => $storedPath,
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => (int) ($file->getSize() ?? 0),
            'uses_count' => 1,
        ]);
    }
}
