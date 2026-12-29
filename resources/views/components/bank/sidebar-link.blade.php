@props([
    'route',
    'icon',
    'label',
    'badge' => null,
    'badgeClass' => 'bg-danger',
    'badgeId' => null,
])
@php
    $isActive = request()->routeIs($route);
    $badgeCount = (int) ($badge ?? 0);
@endphp
<a href="{{ route($route) }}"
   class="wd-side-link {{ $isActive ? 'active' : '' }}">
    <i class="bi {{ $icon }}"></i>
    <span>{{ $label }}</span>
    @if($badgeId !== null || $badgeCount > 0)
        <span @if($badgeId) id="{{ $badgeId }}" @endif
              class="badge {{ $badgeClass }} rounded-pill {{ $attributes->get('data-badge-class') }} {{ $badgeCount <= 0 ? 'd-none' : '' }}">{{ $badgeCount }}</span>
    @endif
</a>
