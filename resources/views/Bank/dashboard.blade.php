@extends('layouts.bank.app')

@section('title', 'الرئيسية والإحصائيات')
@section('page_title', 'الرئيسية والإحصائيات')
@section('page_icon', 'bi-speedometer2')

@section('content')
    <x-bank.period-filter :action="route('bank.dashboard')" :range="$data['range']" />

    @if($data['low_stocks']->isNotEmpty())
        <div class="wd-stock-alert mb-4 no-print">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill text-wd fs-5"></i>
                <strong class="small">تنبيه نواقص بالرصيد ({{ $data['low_stocks']->count() }}):</strong>
                @foreach($data['low_stocks']->take(7) as $stock)
                    <span class="wd-chip red py-0 px-2 small">{{ $stock->bloodProduct?->short_label }} <span class="ltr">{{ $stock->blood_type }}</span>: {{ $stock->quantity }}</span>
                @endforeach
            </div>
            <a href="{{ route('bank.inventory') }}" class="btn btn-sm btn-wd px-3">
                <i class="bi bi-box-seam ms-1"></i> تحديث الرصيد الآن
            </a>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="wd-stat">
                <div class="ic" style="background:#E7F6EE;color:#1B8A5A"><i class="bi bi-cash-stack"></i></div>
                <div class="min-w-0">
                    <div class="v">{{ number_format($data['kpis']['collected_revenue']) }}</div>
                    <div class="l">الإيراد المحصّل فعلياً (ج.م)</div>
                    <small class="text-primary fw-bold">+ {{ number_format($data['kpis']['expected_revenue']) }} ج.م متوقع</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="wd-stat">
                <div class="ic"><i class="bi bi-droplet-fill"></i></div>
                <div class="min-w-0">
                    <div class="v">{{ number_format($data['kpis']['units_requested']) }}</div>
                    <div class="l">وحدات / أكياس مسحوبة</div>
                    <small class="text-muted fw-semibold">تم تسليم {{ number_format($data['kpis']['units_dispensed']) }} فعلياً</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="wd-stat">
                <div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-receipt-cutoff"></i></div>
                <div class="min-w-0">
                    <div class="v">{{ number_format($data['kpis']['total_bookings']) }}</div>
                    <div class="l">إجمالي الطلبات</div>
                    <small class="text-primary fw-bold">نسبة التسليم {{ $data['kpis']['completion_rate'] }}%</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="wd-stat">
                <div class="ic" style="background:#FFF4E0;color:#E08A00"><i class="bi bi-people-fill"></i></div>
                <div class="min-w-0">
                    <div class="v">{{ number_format($data['kpis']['registered_patients']) }}</div>
                    <div class="l">عملاء مسجلون نشطون</div>
                    <small class="text-muted fw-semibold">{{ number_format($data['kpis']['donors_total']) }} متبرع بديل مطلوب</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="wd-panel h-100">
                <div class="mb-3">
                    <h2 class="wd-panel-title"><i class="bi bi-graph-up-arrow text-wd ms-1"></i> منحنى الإيرادات والطلبات</h2>
                    <small class="text-muted">{{ $data['range_subtitle'] }}</small>
                </div>
                <div class="wd-chart-box"><canvas id="chartRevOrders"></canvas></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="wd-panel h-100">
                <h2 class="wd-panel-title mb-1"><i class="bi bi-pie-chart-fill text-wd ms-1"></i> توزيع السحب حسب المشتق</h2>
                <small class="text-muted d-block mb-3">الكمية المسحوبة لكل مشتق دموي</small>
                <div class="wd-chart-box"><canvas id="chartByKind"></canvas></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="wd-panel h-100">
                <h2 class="wd-panel-title mb-1"><i class="bi bi-bar-chart-fill text-wd ms-1"></i> الطلبات حسب فصيلة الدم</h2>
                <small class="text-muted d-block mb-3">إجمالي الوحدات المسحوبة لكل فصيلة خلال الفترة</small>
                <div class="wd-chart-box wd-chart-sm"><canvas id="chartByType"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="wd-panel h-100">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <h2 class="wd-panel-title"><i class="bi bi-wallet2 text-wd ms-1"></i> ملخص الماليات وحالة الطلبات</h2>
                    <a href="{{ route('bank.reports') }}" class="btn btn-sm btn-link text-wd text-decoration-none fw-bold p-0 no-print">
                        التقرير المالي التفصيلي <i class="bi bi-arrow-left"></i>
                    </a>
                </div>
                <small class="text-muted d-block mb-3">المحصّل فعلياً مقابل المتوقع والملغي</small>
                <div class="row g-2 mb-3">
                    <div class="col-4"><div class="wd-fin-mini"><small>محصّل فعلياً</small><b class="text-success">{{ number_format($data['kpis']['collected_revenue']) }} ج</b></div></div>
                    <div class="col-4"><div class="wd-fin-mini"><small>متوقع (نشط)</small><b class="text-warning">{{ number_format($data['kpis']['expected_revenue']) }} ج</b></div></div>
                    <div class="col-4"><div class="wd-fin-mini"><small>ملغي</small><b class="text-danger">{{ number_format($data['kpis']['cancelled_revenue']) }} ج</b></div></div>
                </div>
                <div class="wd-chart-box wd-chart-xs"><canvas id="chartFinancials"></canvas></div>
            </div>
        </div>
    </div>

    <div class="wd-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="wd-panel-title"><i class="bi bi-trophy-fill text-warning ms-1"></i> أعلى 10 مستخدمين مسجلين سحباً من البنك</h2>
                <small class="text-muted">مرتبون حسب إجمالي الوحدات المسحوبة خلال الفترة المختارة</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="wd-chip red">{{ count($data['top_patients']) }} مستخدم</span>
                <a href="{{ route('bank.patients') }}" class="btn btn-sm btn-wd-light no-print">
                    كل العملاء المسجلين <i class="bi bi-arrow-left ms-1"></i>
                </a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-wd table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>المريض المسجل</th><th>الفصيلة</th><th>الحالة المزمنة</th><th>الطلبات</th><th>الوحدات المسحوبة</th><th>إجمالي المدفوعات</th><th>آخر طلب</th></tr>
                </thead>
                <tbody>
                    @forelse($data['top_patients'] as $row)
                        <tr>
                            <td><span class="wd-rank-badge {{ $row['rank_class'] }}">{{ $row['rank'] }}</span></td>
                            <td>
                                <div class="fw-bold">{{ $row['name'] }}</div>
                                <small class="text-muted font-monospace" dir="ltr">{{ $row['phone'] }}</small>
                            </td>
                            <td><span class="badge bg-danger">{{ $row['blood_type'] }}</span></td>
                            <td>
                                @forelse($row['conditions'] as $condLabel)
                                    <span class="wd-chip py-0 px-2 small">{{ $condLabel }}</span>
                                @empty
                                    <span class="text-muted small">لا يوجد</span>
                                @endforelse
                            </td>
                            <td class="fw-bold">{{ $row['orders'] }}</td>
                            <td><strong class="text-wd">{{ $row['bags'] }}</strong></td>
                            <td class="fw-bold text-success">{{ number_format($row['amount']) }} ج.م</td>
                            <td class="small text-muted">{{ $row['last_at'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="bi bi-people fs-3 d-block mb-1 opacity-50"></i>
                                لا توجد بيانات لعملاء مسجلين في هذه الفترة.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.dashboard-js')
@endpush
