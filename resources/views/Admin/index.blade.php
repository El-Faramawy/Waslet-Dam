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
                            مرحباً بك، {{ auth('admin')->user()->name ?? 'مدير النظام' }} 👋
                        </h1>
                        <p class="hero-subtitle">
                            نظرة سريعة على إحصائيات المنظومة والرسائل الواردة
                        </p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center mt-3 mt-md-0" style="gap: 8px;">
                        <a href="{{ route('admins.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-users"></i>
                            <span>المشرفين</span>
                        </a>
                        <a href="{{ route('cities.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-map-pin"></i>
                            <span>المحافظات</span>
                        </a>
                        <a href="{{ route('contact-messages.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-mail"></i>
                            <span>رسائل العملاء</span>
                        </a>
                        <a href="{{ route('settings.index') }}" class="quick-action-btn quick-action-light">
                            <i class="fe fe-settings"></i>
                            <span>الإعدادات</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row mt-3">
        <div class="col-sm-6 col-lg-4">
            <div class="kpi-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="kpi-label">المشرفين</div>
                        <div class="kpi-value text-primary">{{ number_format($stats['total_admins'] ?? 0) }}</div>
                    </div>
                    <div class="p-3 rounded-circle bg-light text-primary">
                        <i class="fe fe-user-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="kpi-card p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="kpi-label">المحافظات</div>
                        <div class="kpi-value text-success">{{ number_format($stats['total_cities'] ?? 0) }}</div>
                    </div>
                    <div class="p-3 rounded-circle bg-light text-success">
                        <i class="fe fe-map fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12 col-lg-4">
            <a href="{{ route('contact-messages.index') }}" class="text-decoration-none d-block">
                <div class="kpi-card p-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="kpi-label">رسائل التواصل</div>
                            <div class="kpi-value text-info">{{ number_format($stats['total_messages'] ?? 0) }}</div>
                        </div>
                        <div class="p-3 rounded-circle bg-light text-info">
                            <i class="fe fe-message-square fs-4"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Contact Messages -->
    <div class="row mt-4">
        <div class="col-12 mb-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fe fe-mail text-success me-1"></i> أحدث استفسارات العملاء (غير المقروءة)
                    </h6>
                    <a href="{{ route('contact-messages.index') }}" class="badge bg-soft-info text-info text-decoration-none">
                        كل الرسائل <i class="fe fe-arrow-left ms-1"></i>
                    </a>
                </div>
                <div class="card-body p-3">
                    @forelse($stats['recent_messages'] ?? [] as $contactMessage)
                        <div class="p-3 mb-2 rounded bg-light border">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark">{{ $contactMessage->name }}</span>
                                <small class="text-muted">{{ $contactMessage->created_at?->diffForHumans() }}</small>
                            </div>
                            <div class="small text-muted mb-1">
                                <i class="fe fe-phone me-1"></i> {{ $contactMessage->phone }}
                                @if($contactMessage->city)
                                    <span class="ms-2">({{ $contactMessage->city->name }})</span>
                                @endif
                            </div>
                            <div class="small text-secondary">{{ Str::limit($contactMessage->message, 90) }}</div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">لا توجد رسائل غير مقروءة حالياً.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
