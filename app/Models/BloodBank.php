<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @SuppressWarnings("PHPMD.TooManyPublicMethods")
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 */
class BloodBank extends Authenticatable
{
    use HasFactory;

    protected $table = 'blood_banks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'hospital_name',
        'kind',
        'city_id',
        'address',
        'phone',
        'phone_alt',
        'hours',
        'email',
        'password',
        'lat',
        'lng',
        'coverage_mode',
        'radius_km',
        'terms_text',
        'is_verified',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'radius_km' => 'integer',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function coveredCities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'blood_bank_city');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(BloodStock::class);
    }

    public function pricingTiers(): HasMany
    {
        return $this->hasMany(BankPricingTier::class);
    }

    public function termPresets(): HasMany
    {
        return $this->hasMany(BankTermPreset::class);
    }

    public function typeRules(): HasMany
    {
        return $this->hasMany(BankTypeRule::class);
    }

    public function typePrices(): HasMany
    {
        return $this->hasMany(BankTypePrice::class);
    }

    public function requestOffers(): HasMany
    {
        return $this->hasMany(BloodRequestOffer::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(BankNotification::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(BankActivityLog::class);
    }

    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }
}
