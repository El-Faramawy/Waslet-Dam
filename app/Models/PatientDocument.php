<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientDocument extends Model
{
    use HasFactory;

    protected $table = 'patient_documents';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sha256_hash',
        'original_name',
        'path',
        'mime_type',
        'size_bytes',
        'uses_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'uses_count' => 'integer',
        ];
    }
}
