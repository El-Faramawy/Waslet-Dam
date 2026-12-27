@extends('layouts.admin.app')

@section('page_title')
    الرئيسية
@endsection

@section('hide_page_header', '1')

@push('admin_css')
    @include('Admin.parts.index-css')
@endpush

@php
    $bookingSummary = $stats['booking_summary'] ?? [];
    $ratingSummary = $stats['rating_summary'] ?? ['average' => 0, 'count' => 0];
    $stockByType = $stats['stock_by_type'] ?? [];
    $stockByProduct = $stats['stock_by_product'] ?? [];
    $totalUnits = max(0, (int) ($stats['total_units'] ?? 0));
@endphp

@section('content')
    {{-- Executive Medical Hero Banner --}}
    <div class="row mt-3">
        <div class="col-12">
            <div class="dashboard-hero">
                <div class="d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 10px;">
                            <span class="hero-badge">
                                <span class="hero-pulse"></span>
                                مركز التحكم والمتابعة المباشرة
                            </span>
                            <span style="color: rgba(255,255,255,0.72); font-size: 12.5px; font-weight: 600;">
                                <i class="fe fe-calendar ml-1"></i> {{ now()->translatedFormat('l، d F Y') }}
                            </span>
                        </div>
                        <h1 class="hero-title">
                            مرحباً بك، {{ auth('admin')->user()->name ?? 'مدير النظام' }}
                        </h1>
                        <p class="hero-subtitle">
                            رؤية شاملة لحظية لشبكة بنوك الدم، الأرصدة المتاحة، الحجوزات، الإيرادات، والطلبات المفتوحة
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center mt-3 mt-lg-0">
                        <a href="{{ route('blood-banks.index') }}" class="quick-action-btn quick-action-primary">
                            <i class="fe fe-activity"></i>
                            <span>بنوك الدم</span>
                        </a>
                        <a href="{{ route('bookings.index') }}" class="quick-action-btn quick-action-glass">
                            <i class="fe fe-calendar"></i>
                            <span>الحجوزات</span>
                        </a>
                        <a href="{{ route('booking-ratings.index') }}" class="quick-action-btn quick-action-glass">
                            <i class="fe fe-star"></i>
                            <span>التقييمات</span>
                        </a>
                        <a href="{{ route('contact-messages.index') }}" class="quick-action-btn quick-action-glass">
                            <i class="fe fe-mail"></i>
                            <span>التواصل</span>
                            @if(($stats['unread_messages'] ?? 0) > 0)
                                <span class="badge badge-danger rounded-pill px-2">{{ $stats['unread_messages'] }}</span>
                            @endif
                        </a>
                        <a href="{{ route('settings.index') }}" class="quick-action-btn quick-action-glass">
                            <i class="fe fe-settings"></i>
                            <span>الإعدادات</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 1: 4 Executive KPI Cards --}}
    <div class="row">
        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('blood-banks.index') }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card kpi-crimson p-4">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="kpi-label">بنوك الدم المفعّلة</div>
                            <div class="kpi-value">{{ number_format($stats['active_banks'] ?? 0) }} <span class="text-muted" style="font-size: 15px; font-weight: 600;">/ {{ number_format($stats['total_banks'] ?? 0) }}</span></div>
                            <div class="kpi-subtext">
                                <span class="kpi-pill kpi-pill-emerald">
                                    <i class="fe fe-check-circle"></i> {{ number_format($stats['verified_banks'] ?? 0) }} موثّق
                                </span>
                            </div>
                        </div>
                        <div class="kpi-icon-wrap icon-crimson">
                            <i class="fe fe-activity"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card kpi-emerald p-4">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <div class="kpi-label">إجمالي الأكياس المتاحة</div>
                        <div class="kpi-value">{{ number_format($totalUnits) }}</div>
                        <div class="kpi-subtext">
                            @if(($stats['low_stock_alerts'] ?? 0) > 0)
                                <span class="kpi-pill kpi-pill-amber">
                                    <i class="fe fe-alert-triangle"></i> {{ number_format($stats['low_stock_alerts']) }} فصيلة رصيدها منخفض
                                </span>
                            @else
                                <span class="kpi-pill kpi-pill-emerald">
                                    <i class="fe fe-shield"></i> الأرصدة في مستوى آمن
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="kpi-icon-wrap icon-emerald">
                        <i class="fe fe-droplet"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('bookings.index') }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card kpi-blue p-4">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="kpi-label">الحجوزات والإيراد المحصّل</div>
                            <div class="kpi-value">{{ number_format($bookingSummary['total'] ?? 0) }}</div>
                            <div class="kpi-subtext">
                                <span class="kpi-pill kpi-pill-blue">
                                    {{ number_format((float) ($bookingSummary['collected_revenue'] ?? 0)) }} ج.م
                                </span>
                                <span class="kpi-pill kpi-pill-emerald">
                                    إتمام {{ $bookingSummary['completion_rate'] ?? 0 }}%
                                </span>
                            </div>
                        </div>
                        <div class="kpi-icon-wrap icon-blue">
                            <i class="fe fe-calendar"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-sm-6 col-xl-3">
            <a href="{{ route('booking-ratings.index') }}" class="text-decoration-none d-block h-100">
                <div class="kpi-card kpi-amber p-4">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <div class="kpi-label">المرضى والطلبات والتقييم</div>
                            <div class="kpi-value">{{ number_format($stats['total_patients'] ?? 0) }} <span class="text-muted" style="font-size: 13px; font-weight: 600;">مريض</span></div>
                            <div class="kpi-subtext">
                                <span class="kpi-pill kpi-pill-crimson">
                                    {{ number_format($stats['open_requests'] ?? 0) }} طلب مفتوح
                                </span>
                                <span class="kpi-pill kpi-pill-amber">
                                    <i class="fa fa-star"></i> {{ $ratingSummary['average'] }} ({{ $ratingSummary['count'] }})
                                </span>
                            </div>
                        </div>
                        <div class="kpi-icon-wrap icon-amber">
                            <i class="fe fe-users"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Row 2: 4 Compact System Counters --}}
    <div class="row">
        <div class="col-sm-6 col-lg-3">
            <x-admin.kpi-card :href="route('blood-products.index')" label="المشتقات الدموية" :value="number_format($stats['total_products'] ?? 0)" icon="fe-layers" color="primary" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-admin.kpi-card :href="route('chronic-conditions.index')" label="الأمراض المزمنة" :value="number_format($stats['total_conditions'] ?? 0)" icon="fe-heart" color="danger" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-admin.kpi-card :href="route('cities.index')" label="المحافظات المغطاة" :value="number_format($stats['total_cities'] ?? 0)" icon="fe-map-pin" color="success" />
        </div>
        <div class="col-sm-6 col-lg-3">
            <x-admin.kpi-card :href="route('contact-messages.index')" label="رسائل غير مقروءة" :value="number_format($stats['unread_messages'] ?? 0) . ' / ' . number_format($stats['total_messages'] ?? 0)" icon="fe-mail" color="info" />
        </div>
    </div>

    {{-- Row 3: Interactive ApexCharts --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h6 class="dashboard-card-title">
                        <i class="fe fe-bar-chart-2"></i>
                        توزيع الرصيد المتاح حسب فصيلة الدم
                    </h6>
                    <span class="badge badge-primary-light">الفصائل السالبة مميّزة بلون داكن</span>
                </div>
                <div class="p-3">
                    <div id="stockByTypeChart" style="min-height: 310px;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h6 class="dashboard-card-title">
                        <i class="fe fe-pie-chart"></i>
                        توزيع حالات الحجوزات
                    </h6>
                    <span class="text-muted small font-weight-bold">{{ number_format($bookingSummary['bags_done'] ?? 0) }} كيس مكتمل</span>
                </div>
                <div class="p-3">
                    <div id="bookingsStatusDonutChart" style="min-height: 310px;"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 4: Stock by Blood Product & Top 5 Blood Banks --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h6 class="dashboard-card-title">
                        <i class="fe fe-layers"></i>
                        الأرصدة حسب المشتق الدموي
                    </h6>
                    <a href="{{ route('blood-products.index') }}" class="btn btn-sm btn-primary-light py-1 px-3" style="font-size: 12px; border-radius: 8px;">
                        إدارة المشتقات
                    </a>
                </div>
                <div class="p-4">
                    @forelse($stockByProduct as $productRow)
                        @php
                            $qty = (int) ($productRow['total'] ?? 0);
                            $percent = $totalUnits > 0 ? round(($qty / $totalUnits) * 100, 1) : 0;
                        @endphp
                        <div class="metric-progress-item">
                            <div class="metric-progress-header">
                                <span>{{ $productRow['name'] }}</span>
                                <span class="text-muted">
                                    <strong class="text-dark">{{ number_format($qty) }}</strong> كيس ({{ $percent }}%)
                                </span>
                            </div>
                            <div class="progress progress-custom">
                                <div class="progress-bar progress-bar-crimson"
                                     role="progressbar"
                                     style="width: {{ min(100, max(2, $percent)) }}%"
                                     aria-valuenow="{{ $percent }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">لا توجد أرصدة مسجلة حتى الآن.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h6 class="dashboard-card-title">
                        <i class="fe fe-award"></i>
                        أعلى 5 بنوك دم من حيث الرصيد المتاح
                    </h6>
                    <a href="{{ route('blood-banks.index') }}" class="btn btn-sm btn-primary-light py-1 px-3" style="font-size: 12px; border-radius: 8px;">
                        كل البنوك
                    </a>
                </div>
                <div class="p-4">
                    @forelse($stats['top_banks'] ?? [] as $bankItem)
                        <div class="bank-rank-item">
                            <div class="bank-rank-badge">{{ $loop->iteration }}</div>
                            <div class="bank-rank-info">
                                <div class="bank-rank-name">
                                    {{ $bankItem->name }}
                                    @if($bankItem->is_verified)
                                        <i class="fe fe-check-circle text-success mr-1" title="بنك موثّق"></i>
                                    @endif
                                </div>
                                <div class="bank-rank-meta">
                                    <i class="fe fe-map-pin ml-1"></i> {{ $bankItem->city?->name ?? 'غير محدد' }}
                                    @if($bankItem->code)
                                        <span class="mx-1">•</span> {{ $bankItem->code }}
                                    @endif
                                </div>
                            </div>
                            <div class="bank-rank-count">
                                {{ number_format((int) ($bankItem->total_units ?? 0)) }} كيس
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">لا توجد بنوك دم مفعّلة حالياً.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Row 5: Recent Bookings & Recent Unread Messages --}}
    <div class="row">
        <div class="col-lg-7">
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h6 class="dashboard-card-title">
                        <i class="fe fe-clock"></i>
                        أحدث 6 حجوزات على المنصة
                    </h6>
                    <a href="{{ route('bookings.index') }}" class="btn btn-sm btn-primary-light py-1 px-3" style="font-size: 12px; border-radius: 8px;">
                        مراقبة كل الحجوزات
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-dashboard table-hover mb-0 text-nowrap">
                        <thead>
                            <tr>
                                <th>الكود</th>
                                <th>بنك الدم</th>
                                <th>المريض</th>
                                <th>الأكياس</th>
                                <th>المبلغ</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stats['recent_bookings'] ?? [] as $booking)
                                <tr>
                                    <td class="font-weight-bold text-primary">{{ $booking->code }}</td>
                                    <td>{{ $booking->bloodBank?->name ?? '-' }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $booking->patient_name }}</div>
                                        <small class="text-muted">{{ $booking->created_at?->diffForHumans() }}</small>
                                    </td>
                                    <td><span class="badge badge-light border font-weight-bold">{{ $booking->total_bags }}</span></td>
                                    <td class="font-weight-bold">{{ number_format((float) $booking->total_amount) }} ج.م</td>
                                    <td>
                                        <x-status-badge :status="$booking->status" class="px-2 py-1 {{ $booking->status === 'pending' ? '' : 'text-white' }}" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">لا توجد حجوزات مسجلة حتى الآن.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="dashboard-card">
                <div class="dashboard-card-header">
                    <h6 class="dashboard-card-title">
                        <i class="fe fe-mail"></i>
                        أحدث رسائل الدعم غير المقروءة
                    </h6>
                    <a href="{{ route('contact-messages.index') }}" class="btn btn-sm btn-primary-light py-1 px-3" style="font-size: 12px; border-radius: 8px;">
                        كل الرسائل
                    </a>
                </div>
                <div class="p-3">
                    @forelse($stats['recent_messages'] ?? [] as $contactMessage)
                        <div class="p-3 mb-2 rounded border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <span class="font-weight-bold text-dark">{{ $contactMessage->name }}</span>
                                    @if($contactMessage->source === 'bank')
                                        <span class="badge badge-info mx-1">بنك دم</span>
                                    @endif
                                    @if($contactMessage->priority === 'urgent')
                                        <span class="badge badge-danger mx-1">عاجلة</span>
                                    @endif
                                </div>
                                <small class="text-muted">{{ $contactMessage->created_at?->diffForHumans() }}</small>
                            </div>
                            <div class="small text-muted mb-1">
                                <i class="fe fe-phone ml-1"></i> {{ $contactMessage->phone }}
                                @if($contactMessage->city)
                                    <span class="mr-2">({{ $contactMessage->city->name }})</span>
                                @endif
                            </div>
                            <div class="small text-secondary">{{ Str::limit($contactMessage->message, 100) }}</div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-5">
                            <i class="fe fe-check-circle d-block mb-2 text-success" style="font-size: 28px;"></i>
                            لا توجد رسائل غير مقروءة حالياً.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('admin_js')
<script>
    $(function () {
        if (typeof ApexCharts === 'undefined') {
            return;
        }

        var stockLabels = {{ \Illuminate\Support\Js::from(array_keys($stockByType)) }};
        var stockValues = {{ \Illuminate\Support\Js::from(array_values($stockByType)) }};
        var barColors = stockLabels.map(function (label) {
            return label.indexOf('-') !== -1 ? '#881337' : '#C62828';
        });

        var stockChartEl = document.querySelector('#stockByTypeChart');
        if (stockChartEl) {
            new ApexCharts(stockChartEl, {
                chart: {
                    type: 'bar',
                    height: 310,
                    fontFamily: 'Cairo, sans-serif',
                    toolbar: { show: false }
                },
                series: [{
                    name: 'عدد الأكياس المتاحة',
                    data: stockValues
                }],
                colors: barColors,
                plotOptions: {
                    bar: {
                        distributed: true,
                        borderRadius: 8,
                        columnWidth: '48%',
                        dataLabels: { position: 'top' }
                    }
                },
                dataLabels: {
                    enabled: true,
                    offsetY: -20,
                    style: {
                        fontSize: '12px',
                        fontWeight: 700,
                        colors: ['#0F172A']
                    }
                },
                legend: { show: false },
                xaxis: {
                    categories: stockLabels,
                    labels: {
                        style: {
                            fontSize: '13px',
                            fontWeight: 700,
                            colors: '#1E293B'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            fontSize: '12px',
                            colors: '#64748B'
                        }
                    }
                },
                grid: {
                    borderColor: '#F1F5F9',
                    strokeDashArray: 4
                },
                tooltip: {
                    y: {
                        formatter: function (val) {
                            return val + ' كيس';
                        }
                    }
                }
            }).render();
        }

        var statusSeries = {{ \Illuminate\Support\Js::from([
            (int) ($bookingSummary['pending'] ?? 0),
            (int) ($bookingSummary['accepted'] ?? 0),
            (int) ($bookingSummary['done'] ?? 0),
            (int) ($bookingSummary['cancelled'] ?? 0),
        ]) }};
        var totalBookings = statusSeries.reduce(function (a, b) { return a + b; }, 0);
        var donutEl = document.querySelector('#bookingsStatusDonutChart');

        if (donutEl) {
            if (totalBookings === 0) {
                donutEl.innerHTML = '<div class="d-flex flex-column align-items-center justify-content-center text-muted" style="height:290px;"><i class="fe fe-calendar mb-2" style="font-size:32px;opacity:.45;"></i><span>لا توجد حجوزات للعرض بعد</span></div>';
            } else {
                new ApexCharts(donutEl, {
                    chart: {
                        type: 'donut',
                        height: 310,
                        fontFamily: 'Cairo, sans-serif'
                    },
                    series: statusSeries,
                    labels: ['قيد الانتظار', 'مقبول', 'مكتمل', 'ملغي'],
                    colors: ['#F59E0B', '#0284C7', '#059669', '#C62828'],
                    stroke: { width: 2, colors: ['#ffffff'] },
                    legend: {
                        position: 'bottom',
                        fontSize: '12.5px',
                        fontWeight: 700
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '64%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'الإجمالي',
                                        fontSize: '13px',
                                        fontWeight: 700,
                                        color: '#64748B'
                                    }
                                }
                            }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        formatter: function (val) {
                            return Math.round(val) + '%';
                        }
                    }
                }).render();
            }
        }
    });
</script>
@endpush
