<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BloodBank;
use App\Repositories\BloodBankRepository;
use Illuminate\Support\Facades\DB;

class BankProfileService
{
    public function __construct(protected BloodBankRepository $bankRepository)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(BloodBank $bank, array $data): bool
    {
        return $this->bankRepository->update($bank, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCoverage(BloodBank $bank, array $data): void
    {
        $cityIds = array_values(array_map('intval', (array) ($data['covered_city_ids'] ?? [])));

        DB::transaction(function () use ($bank, $data, $cityIds): void {
            $this->bankRepository->update($bank, [
                'coverage_mode' => (string) $data['coverage_mode'],
                'radius_km' => (int) $data['radius_km'],
                'lat' => isset($data['lat']) && $data['lat'] !== '' ? (float) $data['lat'] : $bank->lat,
                'lng' => isset($data['lng']) && $data['lng'] !== '' ? (float) $data['lng'] : $bank->lng,
            ]);

            $this->bankRepository->syncCoveredCities($bank, $cityIds);
        });
    }
}
