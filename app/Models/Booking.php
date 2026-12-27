<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'blood_bank_id',
        'patient_id',
        'blood_request_id',
        'city_id',
        'source',
        'patient_name',
        'phone',
        'hospital',
        'total_bags',
        'total_amount',
        'donors_required',
        'tier_title',
        'donor_summary',
        'status',
        'letter_document_id',
        'id_document_id',
        'accepted_at',
        'completed_at',
        'cancelled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_bags' => 'integer',
            'total_amount' => 'integer',
            'donors_required' => 'integer',
            'accepted_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function bloodBank(): BelongsTo
    {
        return $this->belongsTo(BloodBank::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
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

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(BookingRating::class);
    }

    public function patientNotifications(): HasMany
    {
        return $this->hasMany(PatientNotification::class);
    }
}
