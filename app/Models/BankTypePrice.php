<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTypePrice extends Model
{
    use HasFactory;

    protected $table = 'bank_type_prices';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_bank_id',
        'blood_product_id',
        'blood_type',
        'price',
        'tier_prices',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'tier_prices' => 'array',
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
