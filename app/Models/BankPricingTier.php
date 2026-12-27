<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankPricingTier extends Model
{
    use HasFactory;

    protected $table = 'bank_pricing_tiers';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_bank_id',
        'blood_product_id',
        'title',
        'badge',
        'price_per_bag',
        'donors_per_bag',
        'donor_scope',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_bag' => 'integer',
            'donors_per_bag' => 'integer',
            'sort_order' => 'integer',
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

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class, 'tier_id');
    }
}
