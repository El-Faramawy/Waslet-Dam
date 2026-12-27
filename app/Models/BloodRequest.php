<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BloodRequest extends Model
{
    use HasFactory;

    protected $table = 'blood_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'patient_id',
        'city_id',
        'patient_name',
        'phone',
        'hospital',
        'lat',
        'lng',
        'location_label',
        'location_source',
        'urgency',
        'status',
        'letter_document_id',
        'id_document_id',
        'selected_bank_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function letterDocument(): BelongsTo
    {
        return $this->belongsTo(PatientDocument::class, 'letter_document_id');
    }

    public function idDocument(): BelongsTo
    {
        return $this->belongsTo(PatientDocument::class, 'id_document_id');
    }

    public function selectedBank(): BelongsTo
    {
        return $this->belongsTo(BloodBank::class, 'selected_bank_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BloodRequestItem::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(BloodRequestOffer::class);
    }

    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    public function patientNotifications(): HasMany
    {
        return $this->hasMany(PatientNotification::class);
    }
}
