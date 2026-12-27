@props([
    'phone' => '',
    'linkClass' => 'wd-phone-sub',
    'showIcon' => true,
])

@php
    $rawPhone = trim((string) $phone);
    $dialPhone = preg_replace('/[^0-9+]/', '', $rawPhone);
    $isMasked = str_contains($rawPhone, '*');
@endphp

@if($rawPhone !== '' && $rawPhone !== '-')
    @if($isMasked)
        <span class="small text-muted font-monospace" dir="ltr">{{ $rawPhone }}</span>
    @else
        <span class="wd-phone-wrap">
            <a href="tel:{{ $dialPhone }}" class="{{ $linkClass }}">
                @if($showIcon)
                    <i class="bi bi-telephone-fill"></i>
                @endif
                <span class="font-monospace" dir="ltr">{{ $rawPhone }}</span>
            </a>
            <button type="button" class="wd-copy-btn js-copy-phone no-print" data-copy="{{ $rawPhone }}" title="نسخ الرقم" aria-label="نسخ الرقم">
                <i class="bi bi-copy"></i>
            </button>
        </span>
    @endif
@else
    <span class="text-muted small">-</span>
@endif
