<?php

declare(strict_types=1);

namespace App\Support;

class AssetHelper
{
    public static function normalizeStoragePath(string $rawPath): string
    {
        $cleanPath = $rawPath;

        if (filter_var($cleanPath, FILTER_VALIDATE_URL)) {
            $parsed = (string) parse_url($cleanPath, PHP_URL_PATH);
            $storagePos = strpos($parsed, '/storage/');
            $cleanPath = $storagePos !== false ? substr($parsed, $storagePos + 9) : ltrim($parsed, '/');
        }

        $cleanPath = ltrim($cleanPath, '/');

        if (str_starts_with($cleanPath, 'storage/')) {
            return substr($cleanPath, 8);
        }

        return $cleanPath;
    }

    public static function resolveStorageUrl(string $relativePath): ?string
    {
        $cleanPath = ltrim($relativePath, '/');
        $inPublic = is_file(public_path('storage/' . $cleanPath));
        $inStorage = is_file(storage_path('app/public/' . $cleanPath));

        if ($inPublic || $inStorage) {
            return asset('storage/' . $cleanPath);
        }

        return null;
    }

    public static function resolveFileUrl(?string $file): string
    {
        $defaultImg = asset('Admin/imgs/default.jpg');
        $trimmed = trim((string) $file);

        if ($trimmed === '') {
            return $defaultImg;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return self::resolveExternalUrl($trimmed, $defaultImg);
        }

        $relative = ltrim($trimmed, '/');
        if (str_starts_with($relative, 'storage/')) {
            return self::resolveStorageUrl(substr($relative, 8)) ?? $defaultImg;
        }

        if (is_file(public_path($relative))) {
            return asset($relative);
        }

        return self::resolveStorageUrl($relative) ?? $defaultImg;
    }

    protected static function resolveExternalUrl(string $fileUrl, string $defaultImg): string
    {
        $parsedPath = (string) parse_url($fileUrl, PHP_URL_PATH);
        $storagePos = strpos($parsedPath, '/storage/');

        if ($storagePos !== false) {
            $relative = substr($parsedPath, $storagePos + 9);

            return self::resolveStorageUrl($relative) !== null ? $fileUrl : $defaultImg;
        }

        return $fileUrl;
    }
}
