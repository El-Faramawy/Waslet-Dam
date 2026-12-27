@props([
    'step',
    'title',
    'subtitle' => null,
])
<div {{ $attributes->class(['wd-sec-head', 'mb-3']) }}>
    <span class="num">{{ $step }}</span>
    <div>
        <h3>{{ $title }}</h3>
        @if($subtitle)
            <small>{{ $subtitle }}</small>
        @endif
    </div>
</div>
