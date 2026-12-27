<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Support\AssetHelper;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;

if (! function_exists('setting')) {
    /**
     * Retrieve site settings (memoized per request) or a new instance.
     */
    function setting(): Setting
    {
        return once(fn (): Setting => Setting::first() ?? new Setting());
    }
}

if (! function_exists('admin')) {
    function admin(): Guard|StatefulGuard
    {
        return auth()->guard('admin');
    }
}

if (! function_exists('bank')) {
    function bank(): Guard|StatefulGuard
    {
        return auth()->guard('bank');
    }
}

if (! function_exists('patient')) {
    function patient(): Guard|StatefulGuard
    {
        return auth()->guard('patient');
    }
}

if (! function_exists('get_file')) {
    function get_file(?string $file): string
    {
        return AssetHelper::resolveFileUrl($file);
    }
}

if (! function_exists('my_toaster')) {
    function my_toaster(string $message = 'تم بنجاح', string $alertType = 'success'): void
    {
        session()->flash('message', $message);
        session()->flash('type', $alertType);
    }
}

if (! function_exists('tableCheckbox')) {
    function tableCheckbox(int|string $id): string
    {
        $escapedId = htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8');

        return '<input type="checkbox" class="sub_chk" data-id="' . $escapedId . '">';
    }
}

if (! function_exists('tableAction')) {
    function tableAction(int|string $id, bool $edit = false, bool $delete = false, bool $view = false): string
    {
        $escapedId = htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8');
        $parts = [];

        if ($edit) {
            $parts[] = '<button class="btn btn-default btn-primary btn-sm mb-2 mb-xl-0 editBtn"'
                . ' data-toggle="tooltip" title="تعديل" data-id="' . $escapedId . '">'
                . '<i class="fa fa-edit text-white"></i></button>';
        }

        if ($delete) {
            $parts[] = '<button class="btn btn-default btn-danger btn-sm mb-2 mb-xl-0 delete"'
                . ' data-toggle="tooltip" title="حذف" data-id="' . $escapedId . '">'
                . '<i class="fa fa-trash-o text-white"></i></button>';
        }

        if ($view) {
            $parts[] = '<button class="btn btn-default btn-action-view btn-sm mb-2 mb-xl-0 view"'
                . ' data-toggle="tooltip" title="عرض" data-id="' . $escapedId . '">'
                . '<i class="fa fa-eye text-white"></i></button>';
        }

        return implode(' ', $parts);
    }
}

if (! function_exists('tableStatus')) {
    function tableStatus(bool $isActive): string
    {
        $badgeStyle = 'font-size: 11px; font-weight: 600; border-radius: 6px;';

        if ($isActive) {
            return '<span class="badge badge-success px-3 py-2" style="' . $badgeStyle . '">'
                . '<i class="fa fa-check mr-1"></i> مفعل</span>';
        }

        return '<span class="badge badge-danger px-3 py-2" style="' . $badgeStyle . '">'
            . '<i class="fa fa-times mr-1"></i> غير مفعل</span>';
    }
}

if (! function_exists('whatsappNumber')) {
    function whatsappNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '20') || str_starts_with($digits, '39')) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            return '20' . substr($digits, 1);
        }

        if (strlen($digits) === 10 && preg_match('/^(10|11|12|15)/', $digits) === 1) {
            return '20' . $digits;
        }

        return $digits;
    }
}
