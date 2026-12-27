<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Patient extends Authenticatable
{
    use HasFactory;

    protected $table = 'patients';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'password',
        'national_id',
        'blood_type',
        'city_id',
        'address',
        'hospital',
        'chronic_other',
        'default_product_ids',
        'id_document_id',
        'report_document_id',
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
            'default_product_ids' => 'array',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function idDocument(): BelongsTo
    {
        return $this->belongsTo(PatientDocument::class, 'id_document_id');
    }

    public function reportDocument(): BelongsTo
    {
        return $this->belongsTo(PatientDocument::class, 'report_document_id');
    }

    public function chronicConditions(): BelongsToMany
    {
        return $this->belongsToMany(ChronicCondition::class, 'patient_chronic_condition');
    }

    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(PatientNotification::class);
    }
}
