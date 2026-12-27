<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankTypeRule extends Model
{
    use HasFactory;

    protected $table = 'bank_type_rules';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_bank_id',
        'blood_product_id',
        'blood_type',
        'term_preset_id',
        'allowed_tier_ids',
        'custom_term',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allowed_tier_ids' => 'array',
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

    public function termPreset(): BelongsTo
    {
        return $this->belongsTo(BankTermPreset::class, 'term_preset_id');
    }
}
