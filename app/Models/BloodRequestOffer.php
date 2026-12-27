<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodRequestOffer extends Model
{
    use HasFactory;

    protected $table = 'blood_request_offers';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_request_id',
        'blood_bank_id',
        'status',
        'eta_minutes',
        'note',
        'item_offers',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'eta_minutes' => 'integer',
            'item_offers' => 'array',
        ];
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function bloodBank(): BelongsTo
    {
        return $this->belongsTo(BloodBank::class);
    }
}
