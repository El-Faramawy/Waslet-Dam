<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRating extends Model
{
    use HasFactory;

    protected $table = 'booking_ratings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'rater_type',
        'rater_id',
        'score',
        'comment',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rater_id' => 'integer',
            'score' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
