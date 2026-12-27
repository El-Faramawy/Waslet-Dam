<?php

declare(strict_types=1);

namespace App\Traits;

use App\Support\AssetHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait UploadTrait
{
    public function uploadImage(?UploadedFile $file, string $folder = 'uploads', ?string $oldPath = null): ?string
    {
        if (! $file) {
            return $oldPath;
        }

        if ($oldPath) {
            $this->deleteOldFile($oldPath);
        }

        return $file->store($folder, 'public');
    }

    protected function deleteOldFile(string $oldPath): void
    {
        $cleanPath = AssetHelper::normalizeStoragePath($oldPath);

        if ($cleanPath === '' || str_contains($cleanPath, 'default.jpg')) {
            return;
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            Storage::disk('public')->delete($cleanPath);

            return;
        }

        $publicPath = public_path($cleanPath);
        if (is_file($publicPath) && is_writable($publicPath)) {
            unlink($publicPath);
        }
    }
}
