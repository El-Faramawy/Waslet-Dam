<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Account\UploadPatientDocumentRequest;
use App\Models\Patient;
use App\Services\Patient\PatientService;
use Illuminate\Http\JsonResponse;

class PatientDocumentController extends SiteBaseController
{
    public function __construct(protected PatientService $patientService)
    {
    }

    public function store(UploadPatientDocumentRequest $request): JsonResponse
    {
        $currentUser = patient()->user();
        abort_unless($currentUser instanceof Patient, 401);

        $slot = (string) $request->validated('slot');
        $document = $this->patientService->uploadDocument($currentUser, $slot, $request->file('file'));

        return response()->json([
            'data' => [
                'reused' => $document->uses_count > 1,
                'document' => [
                    'id' => $document->id,
                    'name' => $document->original_name,
                    'url' => get_file($document->path),
                    'uses_count' => $document->uses_count,
                ],
            ],
            'message' => $document->uses_count > 1
                ? 'تم ربط الصورة المحفوظة مسبقاً دون تكرارها على السيرفر.'
                : 'تم رفع المستند وحفظه بنجاح.',
        ]);
    }

    public function destroy(string $slot): JsonResponse
    {
        $currentUser = patient()->user();
        abort_unless($currentUser instanceof Patient, 401);
        abort_unless(in_array($slot, ['id', 'report'], true), 404);

        $this->patientService->removeDocument($currentUser, $slot);

        return response()->json([
            'data' => null,
            'message' => 'تم إزالة المستند من حسابك.',
        ]);
    }
}
