<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingItem extends Model
{
    use HasFactory;

    protected $table = 'booking_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'booking_id',
        'blood_product_id',
        'blood_type',
        'bags',
        'tier_id',
        'tier_title',
        'unit_price',
        'subtotal',
        'donors_required',
        'donor_scope',
        'term_snapshot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bags' => 'integer',
            'unit_price' => 'integer',
            'subtotal' => 'integer',
            'donors_required' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function bloodProduct(): BelongsTo
    {
        return $this->belongsTo(BloodProduct::class);
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(BankPricingTier::class, 'tier_id');
    }
}
