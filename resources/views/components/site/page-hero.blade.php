@props([
    'badge',
    'badgeIcon' => 'bi-broadcast',
    'title',
    'subtitle' => null,
])
<header class="wd-book-hero">
    <div class="container position-relative" style="z-index:1">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2 mb-2 fw-bold">
                    <i class="bi {{ $badgeIcon }} ms-1"></i> {{ $badge }}
                </span>
                <h1 class="h3 fw-900 mb-1">{{ $title }}</h1>
                @if($subtitle)
                    <div class="small opacity-75">{{ $subtitle }}</div>
                @endif
            </div>
            {{ $slot }}
        </div>
    </div>
</header>
