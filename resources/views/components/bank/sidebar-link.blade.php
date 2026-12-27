@props([
    'route',
    'icon',
    'label',
    'badge' => null,
    'badgeClass' => 'bg-danger',
])
@php $isActive = request()->routeIs($route); @endphp
<a href="{{ route($route) }}"
   class="nav-link rounded-3 d-flex justify-content-between align-items-center {{ $isActive ? 'active bg-danger text-white' : 'text-dark' }}">
    <span><i class="bi {{ $icon }} ms-2"></i> {{ $label }}</span>
    @if($badge !== null && (int) $badge > 0)
        <span class="badge {{ $badgeClass }} rounded-pill {{ $attributes->get('data-badge-class') }}">{{ $badge }}</span>
    @endif
</a>
