@props([
    'route',
    'icon',
    'label',
    'badge' => null,
    'badgeClass' => 'bg-danger',
])
@php $isActive = request()->routeIs($route); @endphp
<a href="{{ route($route) }}"
   class="wd-side-link {{ $isActive ? 'active' : '' }}">
    <i class="bi {{ $icon }}"></i>
    <span>{{ $label }}</span>
    @if($badge !== null && (int) $badge > 0)
        <span class="badge {{ $badgeClass }} rounded-pill {{ $attributes->get('data-badge-class') }}">{{ $badge }}</span>
    @endif
</a>
