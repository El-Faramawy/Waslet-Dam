<?php

declare(strict_types=1);

namespace App\Services\Notification;

use Illuminate\Support\Facades\Cache;

/**
 * Ultra-lightweight event-driven version stamps stored in file cache (zero MySQL queries).
 * Polling endpoints compare client `?v=` against these stamps and short-circuit immediately
 * whenever nothing changed, eliminating ~99% of database polling load on shared hosting.
 */
class LiveSignalService
{
    private const GLOBAL_BANK_KEY = 'wd_live_banks_global';

    public function bankVersion(int $bankId): string
    {
        $store = Cache::store('file');
        $globalVer = (string) $store->get(self::GLOBAL_BANK_KEY, '0');
        $bankVer = (string) $store->get($this->bankKey($bankId), '0');

        return $globalVer . '-' . $bankVer;
    }

    public function requestVersion(string $code): string
    {
        return (string) Cache::store('file')->get($this->requestKey($code), '0');
    }

    /**
     * Compute combined version token for a patient and/or guest order codes.
     *
     * @param  array<int, string>  $requestCodes
     * @param  array<int, string>  $bookingCodes
     */
    public function ordersVersion(?int $patientId, array $requestCodes, array $bookingCodes): string
    {
        $store = Cache::store('file');
        $parts = [];

        if ($patientId !== null) {
            $parts[] = 'p:' . (string) $store->get($this->patientKey($patientId), '0');
        }
        foreach ($requestCodes as $code) {
            $parts[] = 'r:' . (string) $store->get($this->requestKey($code), '0');
        }
        foreach ($bookingCodes as $code) {
            $parts[] = 'b:' . (string) $store->get($this->bookingKey($code), '0');
        }

        return $parts !== [] ? md5(implode('|', $parts)) : 'empty';
    }

    public function touchBank(int $bankId): void
    {
        Cache::store('file')->forever($this->bankKey($bankId), $this->stamp());
    }

    public function touchAllBanks(): void
    {
        Cache::store('file')->forever(self::GLOBAL_BANK_KEY, $this->stamp());
    }

    public function touchRequest(string $code, ?int $patientId = null): void
    {
        $stamp = $this->stamp();
        $store = Cache::store('file');
        $store->forever($this->requestKey($code), $stamp);
        if ($patientId !== null) {
            $store->forever($this->patientKey($patientId), $stamp);
        }
    }

    public function touchBooking(string $code, int $bankId, ?int $patientId = null): void
    {
        $stamp = $this->stamp();
        $store = Cache::store('file');
        $store->forever($this->bookingKey($code), $stamp);
        $store->forever($this->bankKey($bankId), $stamp);
        if ($patientId !== null) {
            $store->forever($this->patientKey($patientId), $stamp);
        }
    }

    protected function stamp(): string
    {
        return (string) hrtime(true);
    }

    protected function bankKey(int $bankId): string
    {
        return 'wd_live_bank_' . $bankId;
    }

    protected function requestKey(string $code): string
    {
        return 'wd_live_req_' . strtoupper(trim($code));
    }

    protected function bookingKey(string $code): string
    {
        return 'wd_live_book_' . strtoupper(trim($code));
    }

    protected function patientKey(int $patientId): string
    {
        return 'wd_live_patient_' . $patientId;
    }
}
