<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodStock extends Model
{
    use HasFactory;

    protected $table = 'blood_stocks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_bank_id',
        'blood_product_id',
        'blood_type',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function bloodBank(): BelongsTo
    {
        return $this->belongsTo(BloodBank::class);
    }

    public function bloodProduct(): BelongsTo
    {
        return $this->belongsTo(BloodProduct::class);
    }
}
