@props([
    'action',
    'range',
    'submitLabel' => 'تطبيق الفلتر',
])
<form method="GET" action="{{ $action }}" {{ $attributes->class(['wd-panel', 'mb-4', 'no-print']) }}>
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-bold">الفترة</label>
            <select name="period" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="today" {{ ($range['period'] ?? '') === 'today' ? 'selected' : '' }}>اليوم</option>
                <option value="week" {{ ($range['period'] ?? '') === 'week' ? 'selected' : '' }}>آخر أسبوع</option>
                <option value="month" {{ ($range['period'] ?? '') === 'month' ? 'selected' : '' }}>آخر 30 يوماً</option>
                <option value="year" {{ ($range['period'] ?? '') === 'year' ? 'selected' : '' }}>هذا العام</option>
                <option value="all" {{ ($range['period'] ?? '') === 'all' ? 'selected' : '' }}>الكل</option>
                <option value="custom" {{ ($range['period'] ?? '') === 'custom' ? 'selected' : '' }}>فترة مخصصة</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">من</label>
            <input type="date" name="from" class="form-control form-control-sm" value="{{ $range['from'] ?? '' }}">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">إلى</label>
            <input type="date" name="to" class="form-control form-control-sm" value="{{ $range['to'] ?? '' }}">
        </div>
        <div class="col-md-5 d-flex gap-2 justify-content-md-end flex-wrap">
            <button type="submit" class="btn btn-sm btn-wd">{{ $submitLabel }}</button>
            {{ $slot }}
        </div>
    </div>
</form>
