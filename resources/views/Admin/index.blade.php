@extends('layouts.admin.app')

@section('page_title')
    لوحة التحكم | {{ setting()->name ?? 'وصلة دم' }}
@endsection

@push('admin_css')
    @include('Admin.parts.index-css')
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="dashboard-hero">
                <div class="d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="hero-badge">
                                <span class="hero-pulse"></span>
                                لوحة المتابعة المباشرة
                            </span>
                            <span class="text-muted small">{{ now()->translatedFormat('l، d F Y') }}</span>
                        </div>
                        <h1 class="hero-title">
                            مرحباً بك، {{ auth('admin')->user()->name ?? 'مدير النظام' }}
                        </h1>
                        <p class="hero-subtitle">
                            نظرة عامة على بنوك الدم والمشتقات والأرصدة والحجوزات والتقييمات والرسائل الواردة
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center mt-3 mt-md-0" style="gap: 8px;">
                        <a href="{{ route('blood-banks.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-activity"></i>
                            <span>بنوك الدم</span>
                        </a>
                        <a href="{{ route('bookings.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-calendar"></i>
                            <span>الحجوزات</span>
                        </a>
                        <a href="{{ route('booking-ratings.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-star"></i>
                            <span>التقييمات</span>
                        </a>
                        <a href="{{ route('contact-messages.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-mail"></i>
                            <span>التواصل</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('blood-banks.index')" label="بنوك الدم المفعّلة" :value="number_format($stats['active_banks'] ?? 0) . ' / ' . number_format($stats['total_banks'] ?? 0)" icon="fe-activity" color="danger" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card label="إجمالي الأكياس المتاحة" :value="number_format($stats['total_units'] ?? 0)" icon="fe-droplet" color="success" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('bookings.index')" label="إجمالي الحجوزات" :value="number_format($stats['total_bookings'] ?? 0)" icon="fe-calendar" color="primary" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('booking-ratings.index')" label="إجمالي التقييمات" :value="number_format($stats['total_ratings'] ?? 0)" icon="fe-star" color="warning" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('blood-products.index')" label="المشتقات الدموية" :value="number_format($stats['total_products'] ?? 0)" icon="fe-layers" color="dark" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('chronic-conditions.index')" label="الأمراض المزمنة" :value="number_format($stats['total_conditions'] ?? 0)" icon="fe-heart" color="secondary" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('cities.index')" label="المحافظات" :value="number_format($stats['total_cities'] ?? 0)" icon="fe-map" color="success" />
        </div>
        <div class="col-sm-6 col-lg-3 mb-3">
            <x-admin.kpi-card :href="route('contact-messages.index')" label="رسائل غير مقروءة" :value="number_format($stats['unread_messages'] ?? 0) . ' / ' . number_format($stats['total_messages'] ?? 0)" icon="fe-message-square" color="info" />
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-12 mb-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fe fe-mail text-success me-1"></i> أحدث رسائل وتذاكر الدعم (غير المقروءة)
                    </h6>
                    <a href="{{ route('contact-messages.index') }}" class="badge bg-soft-info text-info text-decoration-none">
                        كل الرسائل <i class="fe fe-arrow-left ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @forelse($stats['recent_messages'] ?? [] as $contactMessage)
                        <div class="p-3 mb-2 rounded bg-light border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <span class="fw-bold text-dark">{{ $contactMessage->name }}</span>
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
                                <i class="fe fe-phone me-1"></i> {{ $contactMessage->phone }}
                                @if($contactMessage->city)
                                    <span class="ms-2">({{ $contactMessage->city->name }})</span>
                                @endif
                            </div>
                            <div class="small text-secondary">{{ Str::limit($contactMessage->message, 110) }}</div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">لا توجد رسائل غير مقروءة حالياً.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
