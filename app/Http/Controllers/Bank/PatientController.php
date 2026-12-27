<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Models\BloodBank;
use App\Repositories\ChronicConditionRepository;
use App\Repositories\PatientRepository;
use App\Services\BloodBank\BloodBankSearchService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientController extends BankBaseController
{
    public function __construct(
        protected PatientRepository $patientRepository,
        protected ChronicConditionRepository $itemRepository
    ) {
    }

    public function index(Request $request): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $bloodType = (string) $request->query('blood_type', '');
        $query = $this->patientRepository->getByBankQuery($currentBank->id);
        if ($bloodType !== '') {
            $query->where('blood_type', $bloodType);
        }

        $patients = $query->paginate(20)->withQueryString();
        $conditions = $this->itemRepository->getAllActive();
        $bloodTypes = BloodBankSearchService::BLOOD_TYPES;

        return view('Bank.patients', compact(
            'currentBank',
            'patients',
            'conditions',
            'bloodTypes',
            'bloodType'
        ));
    }

    public function exportCsv(): StreamedResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $patients = $this->patientRepository->getByBankQuery($currentBank->id)->get();

        return response()->streamDownload(function () use ($patients): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['الاسم', 'الهاتف', 'الفصيلة', 'المحافظة', 'الحجوزات', 'الأكياس', 'الإجمالي']);

            foreach ($patients as $patient) {
                fputcsv($handle, [
                    $patient->name,
                    $patient->phone,
                    $patient->blood_type ?? '-',
                    $patient->city?->name ?? '-',
                    (int) ($patient->bank_bookings_count ?? 0),
                    (int) ($patient->bank_total_bags ?? 0),
                    (int) ($patient->bank_total_amount ?? 0),
                ]);
            }
            fclose($handle);
        }, 'bank-patients.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
