<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodRequestItem extends Model
{
    use HasFactory;

    protected $table = 'blood_request_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_request_id',
        'blood_product_id',
        'blood_type',
        'bags',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bags' => 'integer',
        ];
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function bloodProduct(): BelongsTo
    {
        return $this->belongsTo(BloodProduct::class);
    }
}
