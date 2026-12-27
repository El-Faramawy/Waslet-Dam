@extends('layouts.bank.app')

@section('title', 'التقارير المفصلة')
@section('page_title', 'التقارير المفصلة')
@section('page_icon', 'bi-file-earmark-bar-graph-fill')

@section('content')
    <x-bank.period-filter :action="route('bank.reports')" :range="$report['range']" submit-label="تحديث">
        <a href="{{ route('bank.reports.export', request()->query()) }}" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-spreadsheet-fill ms-1"></i> تصدير Excel (CSV)
        </a>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-wd-outline">
            <i class="bi bi-printer-fill ms-1"></i> طباعة A4
        </button>
    </x-bank.period-filter>

    <div class="wd-panel mb-3 no-print">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="repProd">المشتق</label>
                <select class="form-select form-select-sm wd-filter-select" id="repProd">
                    <option value="all">كل المشتقات</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->short_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="repType">الفصيلة</label>
                <select class="form-select form-select-sm wd-filter-select" id="repType">
                    <option value="all">الكل</option>
                    @foreach($bloodTypes as $type)
                        <option value="{{ $type }}">{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="repStatus">الحالة</label>
                <select class="form-select form-select-sm wd-filter-select" id="repStatus">
                    <option value="all">الكل</option>
                    <option value="done">تم التسليم</option>
                    <option value="accepted">مقبول</option>
                    <option value="pending">قيد الانتظار</option>
                    <option value="cancelled">ملغي</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-1" for="repCustomer">العميل</label>
                <select class="form-select form-select-sm wd-filter-select" id="repCustomer">
                    <option value="all">الكل</option>
                    <option value="registered">مسجلون فقط</option>
                    <option value="guest">ضيوف فقط</option>
                </select>
            </div>
        </div>
    </div>

    <ul class="nav wd-subtabs mb-4 no-print" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#rep-financial" type="button" role="tab">
                <i class="bi bi-cash-coin"></i> التقرير المالي
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#rep-products" type="button" role="tab">
                <i class="bi bi-droplet-half"></i> المشتقات والفصائل
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#rep-log" type="button" role="tab">
                <i class="bi bi-journal-text"></i> سجل العمليات الشامل
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="rep-financial" role="tabpanel">
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3"><div class="wd-stat"><div class="ic" style="background:#E7F6EE;color:#1B8A5A"><i class="bi bi-cash-stack"></i></div><div><div class="v">{{ number_format($report['kpis']['collected_revenue']) }}</div><div class="l">الإيراد المحصّل (ج.م)</div></div></div></div>
                <div class="col-6 col-md-3"><div class="wd-stat"><div class="ic" style="background:#FFF4E0;color:#E08A00"><i class="bi bi-hourglass-split"></i></div><div><div class="v">{{ number_format($report['kpis']['expected_revenue']) }}</div><div class="l">الإيراد المتوقع (ج.م)</div></div></div></div>
                <div class="col-6 col-md-3"><div class="wd-stat"><div class="ic"><i class="bi bi-droplet-fill"></i></div><div><div class="v">{{ number_format($report['kpis']['units_dispensed']) }}</div><div class="l">الوحدات المسلّمة</div></div></div></div>
                <div class="col-6 col-md-3"><div class="wd-stat"><div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-graph-up-arrow"></i></div><div><div class="v">{{ $report['kpis']['completion_rate'] }}%</div><div class="l">نسبة الإتمام</div></div></div></div>
            </div>

            <div class="wd-panel mb-4">
                <h3 class="wd-panel-title mb-3"><i class="bi bi-pie-chart text-wd ms-1"></i> الإيرادات حسب المشتق الدموي</h3>
                <div class="table-responsive">
                    <table class="table table-wd align-middle mb-0">
                        <thead><tr><th>المشتق</th><th>عدد الطلبات</th><th>الوحدات المسحوبة</th><th>إجمالي الإيراد (ج.م)</th><th>نسبة الإيراد</th></tr></thead>
                        <tbody>
                            @forelse($report['product_summary'] as $row)
                                <tr>
                                    <td class="fw-bold">{{ $row['product'] }}</td>
                                    <td>{{ $row['orders'] }}</td>
                                    <td><strong class="text-wd">{{ $row['bags'] }}</strong></td>
                                    <td class="fw-bold text-success">{{ number_format($row['revenue']) }} ج.م</td>
                                    <td><span class="wd-chip py-0 px-2 small">{{ $row['revenue_pct'] }}%</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">لا توجد معاملات مالية في هذه الفترة.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="wd-panel">
                <h3 class="wd-panel-title mb-3"><i class="bi bi-receipt text-wd ms-1"></i> سجل المعاملات المالية</h3>
                <div id="repFinTxDT"></div>
            </div>
        </div>

        <div class="tab-pane fade" id="rep-products" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="wd-panel h-100">
                        <h3 class="wd-panel-title mb-3"><i class="bi bi-box-seam text-wd ms-1"></i> حركة المشتقات والرصيد الحالي</h3>
                        <div class="table-responsive">
                            <table class="table table-wd align-middle mb-0">
                                <thead><tr><th>المشتق</th><th>الرصيد الحالي</th><th>المسحوب</th><th>الطلبات</th><th>الإيراد</th></tr></thead>
                                <tbody>
                                    @forelse($report['product_summary'] as $row)
                                        <tr>
                                            <td class="fw-bold">{{ $row['product'] }}</td>
                                            <td><span class="badge bg-success-subtle text-success">{{ $row['current_stock'] }}</span></td>
                                            <td><strong class="text-wd">{{ $row['bags'] }}</strong></td>
                                            <td>{{ $row['orders'] }}</td>
                                            <td class="fw-bold">{{ number_format($row['revenue']) }} ج</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-muted py-3">لا توجد حركات.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="wd-panel h-100">
                        <h3 class="wd-panel-title mb-3"><i class="bi bi-droplet-fill text-wd ms-1"></i> حركة الفصائل الثمانية</h3>
                        <div class="table-responsive">
                            <table class="table table-wd align-middle mb-0">
                                <thead><tr><th>الفصيلة</th><th>الطلبات</th><th>الوحدات المسحوبة</th><th>الإيراد (ج.م)</th></tr></thead>
                                <tbody>
                                    @foreach($report['type_summary'] as $row)
                                        <tr>
                                            <td><span class="badge bg-danger ltr">{{ $row['blood_type'] }}</span></td>
                                            <td>{{ $row['orders'] }}</td>
                                            <td><strong class="text-wd">{{ $row['bags'] }}</strong></td>
                                            <td class="fw-bold text-success">{{ number_format($row['revenue']) }} ج</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="rep-log" role="tabpanel">
            <div class="wd-panel">
                <h3 class="wd-panel-title mb-3"><i class="bi bi-journal-text text-wd ms-1"></i> سجل جميع العمليات والحجوزات</h3>
                <div id="repLogDT"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.reports-js')
@endpush
