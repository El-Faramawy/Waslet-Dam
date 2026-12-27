<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BloodProduct extends Model
{
    use HasFactory;

    protected $table = 'blood_products';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'label',
        'label_en',
        'short_label',
        'unit',
        'group',
        'icon',
        'base_price',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(BloodStock::class);
    }

    public function pricingTiers(): HasMany
    {
        return $this->hasMany(BankPricingTier::class);
    }

    public function typeRules(): HasMany
    {
        return $this->hasMany(BankTypeRule::class);
    }

    public function typePrices(): HasMany
    {
        return $this->hasMany(BankTypePrice::class);
    }

    public function requestItems(): HasMany
    {
        return $this->hasMany(BloodRequestItem::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }
}
