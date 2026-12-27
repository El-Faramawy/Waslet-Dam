<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankTermPreset extends Model
{
    use HasFactory;

    protected $table = 'bank_term_presets';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'blood_bank_id',
        'name',
        'text',
    ];

    public function bloodBank(): BelongsTo
    {
        return $this->belongsTo(BloodBank::class);
    }

    public function typeRules(): HasMany
    {
        return $this->hasMany(BankTypeRule::class, 'term_preset_id');
    }
}
