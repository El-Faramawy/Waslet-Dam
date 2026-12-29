@extends('layouts.site.app')

@section('title', 'طلباتي ومتابعة الحجوزات | ' . (setting()->name ?: 'وصلة دم'))

@section('content')
    @include('layouts.site.navbar')

    <x-site.page-hero
        badge="متابعة لحظية للطلبات والعروض"
        badge-icon="bi-bell-fill"
        title="طلباتي وحجوزاتي"
        subtitle="تابع طلباتك الموحّدة وعروض بنوك الدم وحالة حجوزاتك لحظياً — حتى بدون إنشاء حساب"
    >
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-light text-dark px-3 py-2 js-toggle-sound">
                <i class="bi bi-volume-up-fill text-wd ms-1"></i>
            </button>
            <a href="{{ route('site.request') }}" class="btn btn-light text-wd fw-bold px-3 py-2">
                <i class="bi bi-broadcast ms-1"></i> طلب موحّد جديد
            </a>
        </div>
    </x-site.page-hero>

    <main class="wd-book-body">
        <div class="container">
            <div class="wd-panel mb-4">
                <form id="lookupOrderForm" class="row g-2 align-items-end">
                    <div class="col-md-8 col-lg-9">
                        <label for="lookupCodeInput" class="form-label fw-bold small">
                            <i class="bi bi-search text-wd ms-1"></i> متابعة طلب أو حجز برقم الكود (من أي جهاز)
                        </label>
                        <input type="text" id="lookupCodeInput" name="code" class="form-control text-end" dir="ltr" placeholder="مثال: REQ-16483 أو WD-54321" required>
                    </div>
                    <div class="col-md-4 col-lg-3">
                        <button type="submit" class="btn btn-wd w-100 py-2" id="lookupSubmitBtn">
                            <i class="bi bi-plus-circle ms-1"></i> إضافة لقائمة متابعتي
                        </button>
                    </div>
                </form>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-900 mb-0"><i class="bi bi-broadcast text-wd ms-1"></i> الطلبات الموحّدة وعروض بنوك الدم</h2>
                <span class="badge bg-success-subtle text-success px-3 py-2 fw-bold">
                    <i class="bi bi-volume-up-fill ms-1"></i> إشعار فوري بصوت عند وصول أي عرض أو تحديث
                </span>
            </div>
            <div class="row g-3 mb-5" id="myRequestsGrid"></div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-900 mb-0"><i class="bi bi-calendar2-check-fill text-wd ms-1"></i> الحجوزات والطلبات المؤكدة</h2>
            </div>
            <div class="row g-3" id="myBookingsGrid"></div>
        </div>
    </main>

    @include('layouts.site.footer')
@endsection

@push('scripts')
    @include('Site.parts.orders-js')
@endpush
