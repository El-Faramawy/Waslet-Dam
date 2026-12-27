<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Controllers\Controller;
use App\Models\BloodBank;

abstract class BankBaseController extends Controller
{
    protected function currentBank(): BloodBank
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        return $currentBank;
    }
}
