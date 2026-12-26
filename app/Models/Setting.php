<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'settings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'logo',
        'fav_icon',
        'phone',
        'whatsapp',
        'email',
        'address',
        'working_hours',
        'facebook',
        'twitter',
        'telegram',
        'youtube',
        'about_us',
        'terms_conditions',
        'privacy_policy',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [];
    }

    public function getLogoAttribute(?string $value): ?string
    {
        if (empty($value)) {
            return request()->is('admin*') ? null : get_file(null);
        }

        return get_file($value);
    }

    public function getFavIconAttribute(?string $value): ?string
    {
        if (empty($value)) {
            return request()->is('admin*') ? null : get_file(null);
        }

        return get_file($value);
    }
}
