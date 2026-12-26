<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function site(string $page = 'index'): Response
    {
        $allowed = ['index', 'booking', 'request', 'account', 'contact', 'login', 'dashboard'];
        abort_unless(in_array($page, $allowed, true), 404);

        $filePath = resource_path("views/Site/{$page}.html");
        abort_unless(is_file($filePath), 404);

        $html = $this->rewriteAssetPaths((string) file_get_contents($filePath));

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function bank(string $page = 'dashboard'): Response
    {
        $allowed = [
            'login',
            'dashboard',
            'inventory',
            'requests',
            'bookings',
            'patients',
            'reports',
            'pricing',
            'profile',
            'notifications',
            'contact',
        ];
        abort_unless(in_array($page, $allowed, true), 404);

        $filePath = resource_path("views/Bank/{$page}.html");
        abort_unless(is_file($filePath), 404);

        $html = $this->rewriteAssetPaths((string) file_get_contents($filePath));

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function rewriteAssetPaths(string $html): string
    {
        $assetsUrl = asset('Site/assets');
        $html = str_replace(['../assets/', '"assets/', "'assets/"], [$assetsUrl.'/', '"'.$assetsUrl.'/', "'".$assetsUrl.'/'], $html);

        // Inject current Laravel CSRF token automatically
        $csrfToken = csrf_token();
        $html = str_replace('<meta name="csrf-token" content="">', '<meta name="csrf-token" content="'.$csrfToken.'">', $html);

        return $html;
    }
}
