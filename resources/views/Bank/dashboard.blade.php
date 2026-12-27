@extends('layouts.bank.app')

@section('title', 'الرئيسية والإحصائيات')
@section('page_title', 'نظرة عامة والإحصائيات')

@section('content')
    @php
        $range = $data['range'];
        $kpis = $data['kpis'];
    @endphp

    {{-- Period Filter --}}
    <x-bank.period-filter :action="route('bank.dashboard')" :range="$range" />

    {{-- Critical Low Stock Alert --}}
    @if($data['low_stocks']->isNotEmpty())
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <strong>تنبيه نواقص:</strong>
            @foreach($data['low_stocks']->take(8) as $stock)
                <span class="badge bg-danger">{{ $stock->bloodProduct?->short_label }} {{ $stock->blood_type }}: {{ $stock->quantity }}</span>
            @endforeach
            <a href="{{ route('bank.inventory') }}" class="btn btn-sm btn-outline-dark me-auto">تحديث الرصيد</a>
        </div>
    @endif

    {{-- KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2"><x-stat-card icon="bi-cash-coin" :value="number_format($kpis['collected_revenue'])" label="الإيراد المحصّل (ج)" icon-bg="#E7F6EE" icon-color="#1B8A5A" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="bi-hourglass-split" :value="number_format($kpis['expected_revenue'])" label="إيراد متوقع (ج)" icon-bg="#FFF4E0" icon-color="#E08A00" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="bi-droplet-fill" :value="number_format($kpis['units_dispensed'])" label="وحدات مسلّمة" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="bi-calendar2-check" :value="number_format($kpis['total_bookings'])" label="إجمالي الحجوزات" icon-bg="#E8F1FB" icon-color="#1976D2" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="bi-graph-up-arrow" :value="$kpis['completion_rate'] . '%'" label="نسبة التسليم" icon-bg="#F3E5F5" icon-color="#7B1FA2" /></div>
        <div class="col-6 col-xl-2"><x-stat-card icon="bi-people-fill" :value="$kpis['registered_patients']" label="عملاء مسجلون" icon-bg="#E0F7FA" icon-color="#00838F" /></div>
    </div>

    {{-- 4 Charts --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-6"><div class="wd-panel"><h6 class="fw-800 mb-3">الإيرادات اليومية المحصّلة</h6><canvas id="revenueChart" height="190"></canvas></div></div>
        <div class="col-lg-6"><div class="wd-panel"><h6 class="fw-800 mb-3">حالة الطلبات</h6><canvas id="statusChart" height="190"></canvas></div></div>
        <div class="col-lg-6"><div class="wd-panel"><h6 class="fw-800 mb-3">توزيع المشتقات الدموية</h6><canvas id="productChart" height="190"></canvas></div></div>
        <div class="col-lg-6"><div class="wd-panel"><h6 class="fw-800 mb-3">الطلب حسب الفصيلة</h6><canvas id="typeChart" height="190"></canvas></div></div>
    </div>

    {{-- Top 10 Registered Patients --}}
    <div class="wd-panel">
        <h6 class="fw-800 mb-3"><i class="bi bi-trophy-fill text-warning ms-1"></i> أعلى 10 عملاء مسجلين سحباً خلال الفترة</h6>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>العميل</th><th>الهاتف</th><th>الفصيلة</th><th>الطلبات</th><th>الوحدات</th><th>الإجمالي (ج)</th></tr>
                </thead>
                <tbody>
                    @forelse($data['top_patients'] as $idx => $row)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-bold">{{ $row['name'] }}</td>
                            <td class="font-monospace">{{ $row['phone'] }}</td>
                            <td><span class="badge bg-danger">{{ $row['blood_type'] }}</span></td>
                            <td>{{ $row['orders'] }}</td>
                            <td>{{ $row['bags'] }}</td>
                            <td>{{ number_format($row['amount']) }} ج</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">لا توجد بيانات في هذه الفترة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const charts = {{ Js::from($data['charts']) }};
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: { labels: charts.revenue.labels, datasets: [{ label: 'ج.م', data: charts.revenue.values, borderColor: '#C62828', tension: 0.3, fill: true, backgroundColor: 'rgba(198,40,40,0.08)' }] },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: { labels: charts.status.labels, datasets: [{ data: charts.status.values, backgroundColor: ['#F59E0B', '#3B82F6', '#10B981', '#EF4444'] }] }
});
new Chart(document.getElementById('productChart'), {
    type: 'bar',
    data: { labels: charts.products.labels, datasets: [{ label: 'وحدات', data: charts.products.values, backgroundColor: '#1976D2' }] },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('typeChart'), {
    type: 'bar',
    data: { labels: charts.types.labels, datasets: [{ label: 'وحدات', data: charts.types.values, backgroundColor: '#C62828' }] },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>
@endpush
