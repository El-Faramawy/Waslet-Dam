@props([
    'action',
    'range',
    'submitLabel' => 'تطبيق',
])
@php
    $activePeriod = $range['period'] ?? 'month';
    $periods = [
        'today' => 'اليوم',
        'week' => 'أسبوع',
        'month' => 'شهر',
        'year' => 'سنة',
        'all' => 'الكل',
    ];
@endphp
<form method="GET" action="{{ $action }}" {{ $attributes->class(['wd-panel', 'mb-3', 'no-print']) }}>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="wd-filter-pills" role="group" aria-label="فلتر الفترة الزمنية">
            @foreach($periods as $key => $label)
                <a href="{{ $action . '?' . http_build_query(array_merge(request()->except(['period', 'from', 'to', 'page']), ['period' => $key])) }}"
                   class="btn {{ $activePeriod === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <input type="hidden" name="period" value="custom">
            @foreach(request()->except(['period', 'from', 'to', 'page']) as $qKey => $qVal)
                @if(is_string($qVal) && $qVal !== '')
                    <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                @endif
            @endforeach
            <div class="d-flex align-items-center gap-1">
                <label class="small fw-bold text-muted" for="pfFrom">من</label>
                <input type="date" id="pfFrom" name="from" class="form-control form-control-sm" value="{{ $range['from'] ?? '' }}">
            </div>
            <div class="d-flex align-items-center gap-1">
                <label class="small fw-bold text-muted" for="pfTo">إلى</label>
                <input type="date" id="pfTo" name="to" class="form-control form-control-sm" value="{{ $range['to'] ?? '' }}">
            </div>
            <button type="submit" class="btn btn-sm btn-wd">{{ $submitLabel }}</button>
            {{ $slot }}
        </div>
    </div>
</form>
