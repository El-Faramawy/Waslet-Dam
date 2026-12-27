<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Models\BloodBank;
use App\Services\BloodBank\BankPortalViewService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientController extends BankBaseController
{
    public function __construct(protected BankPortalViewService $viewService)
    {
    }

    public function index(Request $request): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $pageData = $this->viewService->getPatientsPageData(
            $currentBank,
            (string) $request->query('blood_type', '')
        );

        return view('Bank.patients', array_merge(['currentBank' => $currentBank], $pageData));
    }

    public function exportCsv(): StreamedResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $rows = $this->viewService->getPatientsCsvRows($currentBank);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['الاسم', 'الهاتف', 'الفصيلة', 'المحافظة', 'الحجوزات', 'الأكياس', 'الإجمالي']);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 'bank-patients.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
