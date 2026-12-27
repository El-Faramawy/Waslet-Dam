@props([
    'icon',
    'value',
    'label',
    'iconBg' => null,
    'iconColor' => null,
])
@php
    $iconStyle = trim(
        ($iconBg ? "background: {$iconBg};" : '') .
        ($iconColor ? "color: {$iconColor};" : '')
    );
@endphp
<div {{ $attributes->class(['wd-stat']) }}>
    <div class="ic" @if($iconStyle !== '') style="{{ $iconStyle }}" @endif>
        <i class="bi {{ $icon }}"></i>
    </div>
    <div>
        <div class="v">{{ $value }}</div>
        <div class="l">{{ $label }}</div>
    </div>
</div>
