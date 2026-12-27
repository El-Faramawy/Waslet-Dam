@extends('layouts.bank.app')

@section('title', 'التقارير المفصلة')
@section('page_title', 'التقارير المالية وحركة المشتقات وسجل العمليات')

@push('styles')
<style>
@media print {
    .wd-sidebar, .no-print { display: none !important; }
    .wd-dash-main { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .table-responsive { overflow: visible !important; }
    .wd-print-header { display: block !important; }
    table { font-size: 11px !important; width: 100% !important; }
}
</style>
@endpush

@section('content')
    @php
        $range = $report['range'];
        $kpis = $report['kpis'];
    @endphp

    <x-bank.period-filter :action="route('bank.reports')" :range="$range" submit-label="تحديث التقرير">
        <a href="{{ route('bank.reports.export', request()->query()) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel ms-1"></i> CSV</a>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer ms-1"></i> طباعة A4</button>
    </x-bank.period-filter>

    {{-- 1. Financial Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="wd-panel text-center"><div class="small text-muted">الإيراد المحصّل</div><div class="h4 fw-900 text-success mb-0">{{ number_format($kpis['collected_revenue']) }} ج</div></div></div>
        <div class="col-6 col-md-3"><div class="wd-panel text-center"><div class="small text-muted">الإيراد المتوقع</div><div class="h4 fw-900 text-warning mb-0">{{ number_format($kpis['expected_revenue']) }} ج</div></div></div>
        <div class="col-6 col-md-3"><div class="wd-panel text-center"><div class="small text-muted">الوحدات المسلّمة</div><div class="h4 fw-900 text-danger mb-0">{{ number_format($kpis['units_dispensed']) }}</div></div></div>
        <div class="col-6 col-md-3"><div class="wd-panel text-center"><div class="small text-muted">نسبة الإتمام</div><div class="h4 fw-900 text-primary mb-0">{{ $kpis['completion_rate'] }}%</div></div></div>
    </div>

    {{-- 2. Product & Blood Type Movement --}}
    <div class="wd-panel mb-4">
        <h6 class="fw-800 mb-3">حركة المشتقات والفصائل</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="table-light"><tr><th>المشتق</th><th>الفصيلة</th><th>إجمالي الوحدات</th><th>الإيراد المحصّل (ج)</th></tr></thead>
                <tbody>
                    @forelse($report['product_summary'] as $row)
                        <tr>
                            <td>{{ $row['product'] }}</td>
                            <td><span class="badge bg-danger">{{ $row['blood_type'] }}</span></td>
                            <td>{{ $row['bags'] }}</td>
                            <td>{{ number_format($row['revenue']) }} ج</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">لا توجد حركات.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 3. Operations Log --}}
    <div class="wd-panel">
        <h6 class="fw-800 mb-3">سجل العمليات الشامل ({{ $report['bookings']->count() }})</h6>
        <div class="table-responsive">
            <table class="table table-striped table-sm mb-0">
                <thead class="table-light"><tr><th>الكود</th><th>العميل / الهاتف</th><th>المصدر</th><th>الأكياس</th><th>المبلغ</th><th>الحالة</th><th>التاريخ</th></tr></thead>
                <tbody>
                    @forelse($report['bookings'] as $booking)
                        <tr>
                            <td class="font-monospace">{{ $booking->code }}</td>
                            <td><strong>{{ $booking->patient_name }}</strong><div class="small text-muted font-monospace" dir="ltr">{{ $booking->phone }}</div></td>
                            <td>{{ $booking->source === 'request' ? 'طلب موحّد' : 'مباشر' }}</td>
                            <td>{{ $booking->total_bags }}</td>
                            <td>{{ number_format($booking->total_amount) }} ج</td>
                            <td><x-status-badge :status="$booking->status" /></td>
                            <td class="small">{{ $booking->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">لا توجد عمليات في هذه الفترة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
