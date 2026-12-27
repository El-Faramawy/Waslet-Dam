<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Models\PatientDocument;
use App\Repositories\PatientDocumentRepository;
use Illuminate\Http\UploadedFile;

class DocumentDeduplicationService
{
    public function __construct(protected PatientDocumentRepository $docRepository)
    {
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
