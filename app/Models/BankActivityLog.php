<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankActivityLog extends Model
{
    use HasFactory;

    protected $table = 'bank_activity_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_bank_id',
        'type',
        'message',
    ];

    public function bloodBank(): BelongsTo
    {
        return $this->belongsTo(BloodBank::class);
    }
}
