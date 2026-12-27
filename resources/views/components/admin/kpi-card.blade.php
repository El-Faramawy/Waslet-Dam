@props([
    'label',
    'value',
    'icon',
    'color' => 'primary',
    'href' => null,
])
@php
    $card = '<div class="kpi-card p-4"><div class="d-flex align-items-center justify-content-between">'
        . '<div><div class="kpi-label">' . e($label) . '</div>'
        . '<div class="kpi-value text-' . e($color) . '">' . e($value) . '</div></div>'
        . '<div class="p-3 rounded-circle bg-light text-' . e($color) . '">'
        . '<i class="fe ' . e($icon) . ' fs-4"></i></div></div></div>';
@endphp
@if($href)
    <a href="{{ $href }}" class="text-decoration-none d-block">{!! $card !!}</a>
@else
    {!! $card !!}
@endif
