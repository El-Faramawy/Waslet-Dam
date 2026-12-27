@extends('layouts.site.app')

@section('title', 'حسابي | ' . (setting()->name ?: 'وصلة دم'))

@section('content')
    @if($accountData === null)
        {{-- Guest View: Optional Login / Register --}}
        <main class="wd-auth">
            <div class="container-fluid">
                <div class="row min-vh-100">
                    <aside class="col-lg-5 wd-auth-side d-none d-lg-flex">
                        <svg class="wd-ecg-svg" viewBox="0 0 1200 70" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M0,38 L220,38 L242,38 L256,14 L272,62 L288,6 L306,48 L322,38 L580,38 L602,38 L616,14 L632,62 L648,6 L666,48 L682,38 L940,38 L962,38 L976,14 L992,62 L1008,6 L1026,48 L1042,38 L1200,38" />
                        </svg>
                        <div class="position-relative" style="z-index:2">
                            <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-3 text-white text-decoration-none mb-4">
                                <img src="{{ asset('Site/assets/img/logo.png') }}" alt="وصلة دم" class="wd-auth-logo-lg">
                                <span><span class="d-block fs-2 fw-900">وصلة دم</span><small class="opacity-75">حساب المريض (اختياري)</small></span>
                            </a>
                            <h1 class="fw-800 mb-3" style="line-height:1.5">بياناتك ومستنداتك جاهزة<br>في كل طلب بدون تكرار</h1>
                            <p class="opacity-75 mb-4">التسجيل اختياري تماماً — يمكنك دائماً الحجز كضيف، لكن إنشاء حساب يوفّر عليك الوقت ويمنع تكرار رفع نفس الصور على السيرفر.</p>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle-fill"></i> ملء بياناتك وفصيلتك ومرضك المزمن تلقائياً في كل طلب</li>
                                <li><i class="bi bi-check-circle-fill"></i> رفع صورة البطاقة مرة واحدة فقط بدون تكرار (SHA-256)</li>
                                <li><i class="bi bi-check-circle-fill"></i> حفظ التقرير الطبي للحالات المزمنة</li>
                                <li><i class="bi bi-check-circle-fill"></i> متابعة كل طلباتك وحجوزاتك وعروض بنوك الدم</li>
                            </ul>
                        </div>
                        <div class="position-relative small opacity-75"><i class="bi bi-shield-check ms-1"></i> الحساب اختياري ومجاني بالكامل</div>
                    </aside>

                    <section class="col-lg-7 d-flex align-items-center justify-content-center py-5 px-3">
                        <div class="wd-auth-form" style="max-width:560px">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <a href="{{ route('home') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-right ms-1"></i> العودة للرئيسية</a>
                                <span class="badge bg-wd-soft text-wd rounded-pill px-3 py-1 fw-bold">حساب اختياري للمرضى</span>
                            </div>

                            <div class="wd-segment mb-4">
                                <input type="radio" class="btn-check" name="authTab" id="tabLogin" value="login" checked>
                                <label class="btn py-2" for="tabLogin"><i class="bi bi-box-arrow-in-left ms-1"></i> تسجيل الدخول</label>
                                <input type="radio" class="btn-check" name="authTab" id="tabRegister" value="register">
                                <label class="btn py-2" for="tabRegister"><i class="bi bi-person-plus-fill ms-1"></i> إنشاء حساب جديد</label>
                            </div>

                            <div id="pLoginWrap">
                                <h2 class="fw-800 mb-1">مرحباً بعودتك</h2>
                                <p class="text-muted mb-3">سجّل الدخول برقم الموبايل لاستخدام بياناتك ومستنداتك المحفوظة.</p>
                                <div class="alert alert-danger d-none py-2" id="pLoginError"></div>

                                <form id="pLoginForm">
                                    <div class="mb-3">
                                        <label class="form-label" for="loginPhone">رقم الموبايل</label>
                                        <input type="tel" class="form-control text-end" name="phone" id="loginPhone" dir="ltr" placeholder="01xxxxxxxxx" required maxlength="11">
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label" for="loginPass">كلمة المرور</label>
                                        <input type="password" class="form-control" name="password" id="loginPass" placeholder="••••••" required>
                                    </div>
                                    <button type="submit" class="btn btn-wd w-100 py-3"><i class="bi bi-box-arrow-in-left ms-1"></i> دخول إلى حسابي</button>
                                </form>
                            </div>

                            <div id="pRegisterWrap" class="d-none">
                                <h2 class="fw-800 mb-1">إنشاء حساب مريض</h2>
                                <p class="text-muted mb-3">احفظ بياناتك وحالتك الصحية لتظهر تلقائياً في كل طلب.</p>
                                <div class="alert alert-danger d-none py-2" id="pRegError"></div>

                                <form id="pRegisterForm">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">الاسم بالكامل</label>
                                            <input type="text" class="form-control" name="name" required minlength="3">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">رقم الموبايل</label>
                                            <input type="tel" class="form-control text-end" name="phone" dir="ltr" placeholder="01xxxxxxxxx" required maxlength="11">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">كلمة المرور</label>
                                            <input type="password" class="form-control" name="password" minlength="6" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">تأكيد كلمة المرور</label>
                                            <input type="password" class="form-control" name="password_confirmation" minlength="6" required>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">فصيلة الدم (اختياري)</label>
                                            <select class="form-select" name="blood_type">
                                                <option value="">غير محددة</option>
                                                @foreach($bloodTypes as $type)
                                                    <option value="{{ $type }}">{{ $type }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-7">
                                            <label class="form-label">المحافظة</label>
                                            <select class="form-select" name="city_id">
                                                <option value="">اختر المحافظة...</option>
                                                @foreach($cities as $city)
                                                    <option value="{{ $city->id }}">{{ $city->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">المستشفى المعالج (اختياري)</label>
                                            <input type="text" class="form-control" name="hospital">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label d-block mb-2">أمراض مزمنة (اختياري)</label>
                                            <div class="wd-check-grid">
                                                @foreach($conditions as $condition)
                                                    <label class="wd-check-chip">
                                                        <input type="checkbox" name="chronic_condition_ids[]" value="{{ $condition->id }}">
                                                        <span>{{ $condition->label }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-wd w-100 py-3"><i class="bi bi-person-check-fill ms-1"></i> إنشاء الحساب وحفظ البيانات</button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            @if($guestRequests->isNotEmpty())
                                <div class="mt-4 p-3 rounded-4 bg-light border">
                                    <h6 class="fw-800 mb-2">طلباتك الموحّدة من هذا الجهاز</h6>
                                    @foreach($guestRequests as $req)
                                        <div class="d-flex justify-content-between align-items-center py-1 small">
                                            <span class="font-monospace">{{ $req->code }}</span>
                                            <span class="badge bg-danger">{{ $req->offers->where('status', 'offered')->count() }} عروض</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>
        </main>
    @else
        {{-- Authenticated Patient Account View --}}
        @php
            $patient = $accountData['patient'];
            $bookings = $accountData['bookings'];
            $requests = $accountData['requests'];
            $selectedConditions = $patient->chronicConditions->pluck('id')->all();
            $defaultProductIds = $patient->default_product_ids ?? [];
        @endphp

        @include('layouts.site.navbar')

        <header class="wd-dash-hero">
            <div class="container position-relative" style="z-index:1">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ asset('Site/assets/img/logo.png') }}" class="wd-sub-logo" alt="وصلة دم">
                        <div>
                            <div class="small opacity-75 mb-1"><i class="bi bi-person-check-fill ms-1"></i> حساب مريض محفوظ</div>
                            <h1 class="h3 fw-900 mb-1">{{ $patient->name }}</h1>
                            <div class="small">
                                @if($patient->blood_type)<span class="badge bg-light text-danger ms-1">{{ $patient->blood_type }}</span>@endif
                                <span>{{ $patient->phone }}</span>
                                @if($patient->city)<span> · {{ $patient->city->name }}</span>@endif
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('site.logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-light text-danger px-4"><i class="bi bi-box-arrow-right ms-1"></i> تسجيل الخروج</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="wd-dash-body">
            <div class="container">
                <ul class="nav nav-pills wd-dash-nav flex-nowrap overflow-auto mb-4" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-p-orders" type="button"><i class="bi bi-clock-history"></i> طلباتي وحجوزاتي</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-p-docs" type="button"><i class="bi bi-cloud-check-fill"></i> المستندات المحفوظة</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-p-profile" type="button"><i class="bi bi-heart-pulse-fill"></i> البيانات والحالة الصحية</button></li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-p-orders">
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="wd-panel h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h2 class="wd-panel-title"><i class="bi bi-broadcast text-wd ms-1"></i> الطلبات الموحّدة</h2>
                                        <a href="{{ url('request') }}" class="btn btn-sm btn-wd-light">+ طلب جديد</a>
                                    </div>
                                    @forelse($requests as $req)
                                        <div class="p-3 border rounded-3 mb-2">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="font-monospace">{{ $req->code }}</strong>
                                                <x-status-badge :status="$req->status" />
                                            </div>
                                            <div class="small text-muted">{{ $req->items->map(fn ($item) => $item->bags . ' × ' . ($item->bloodProduct?->short_label ?? '') . ' ' . $item->blood_type)->implode('، ') }}</div>
                                            <div class="d-flex justify-content-between align-items-center mt-1">
                                                <span class="small text-primary">{{ $req->offers->where('status', 'offered')->count() }} عروض قبول متاحة</span>
                                                <a href="{{ route('site.request', ['code' => $req->code]) }}" class="btn btn-sm btn-outline-danger">متابعة العروض</a>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-muted small py-3 text-center">لا توجد طلبات موحّدة حالياً.</div>
                                    @endforelse
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="wd-panel h-100">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h2 class="wd-panel-title"><i class="bi bi-calendar2-check text-wd ms-1"></i> الحجوزات</h2>
                                        <a href="{{ route('home') }}" class="btn btn-sm btn-wd-light">+ بحث وحجز</a>
                                    </div>
                                    @forelse($bookings as $booking)
                                        <div class="p-3 border rounded-3 mb-2">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="font-monospace">{{ $booking->code }}</strong>
                                                <x-status-badge :status="$booking->status" />
                                            </div>
                                            <div class="small fw-bold">{{ $booking->bloodBank?->name }}</div>
                                            <div class="small text-muted">{{ $booking->total_bags }} أكياس · {{ number_format($booking->total_amount) }} ج</div>
                                            @if($booking->status === 'done' && $booking->completed_at)
                                                @php
                                                    $unlockAt = $booking->completed_at->copy()->addHours(24);
                                                    $myRating = $booking->ratings->firstWhere('rater_type', 'patient');
                                                    $peerRating = $booking->ratings->firstWhere('rater_type', 'bank');
                                                @endphp
                                                <div class="mt-2 pt-2 border-top small">
                                                    @if(now()->lt($unlockAt) && $myRating === null)
                                                        <button type="button" class="btn btn-sm btn-warning js-open-rate"
                                                                data-booking-id="{{ $booking->id }}" data-code="{{ $booking->code }}">
                                                            <i class="bi bi-star-fill ms-1"></i> قيّم البنك (سري 24 ساعة)
                                                        </button>
                                                    @elseif(now()->lt($unlockAt))
                                                        <span class="text-muted"><i class="bi bi-shield-lock-fill ms-1"></i> تم التقييم — يُكشف بعد 24 ساعة</span>
                                                    @elseif($peerRating)
                                                        <span class="text-success">تقييم البنك لك: <strong>{{ $peerRating->score }} / 5 ★</strong></span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="text-muted small py-3 text-center">لا توجد حجوزات مسجلة حالياً.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-p-docs">
                        <div class="wd-panel">
                            <h2 class="wd-panel-title mb-1"><i class="bi bi-cloud-check-fill text-wd ms-1"></i> المستندات المحفوظة (بدون تكرار عبر SHA-256)</h2>
                            <p class="small text-muted mb-3">تُحفظ كل صورة مرة واحدة فقط وتُربط تلقائياً بكل طلباتك دون إهدار مساحة السيرفر.</p>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">البطاقة الشخصية</label>
                                    <input type="file" class="form-control mb-2 js-doc-upload" data-slot="id" accept="image/*">
                                    <div id="doc-preview-id" class="small">
                                        @if($patient->idDocument)
                                            <img src="{{ get_file($patient->idDocument->path) }}" class="img-thumbnail mb-2" style="max-height:160px">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-success"><i class="bi bi-check-circle-fill"></i> {{ $patient->idDocument->original_name }} (مستخدم {{ $patient->idDocument->uses_count }} مرة)</span>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-doc-remove" data-slot="id">إزالة</button>
                                            </div>
                                        @else
                                            <span class="text-muted">لم تُرفع صورة البطاقة بعد.</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold">التقرير الطبي (اختياري)</label>
                                    <input type="file" class="form-control mb-2 js-doc-upload" data-slot="report" accept="image/*">
                                    <div id="doc-preview-report" class="small">
                                        @if($patient->reportDocument)
                                            <img src="{{ get_file($patient->reportDocument->path) }}" class="img-thumbnail mb-2" style="max-height:160px">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="text-success"><i class="bi bi-check-circle-fill"></i> {{ $patient->reportDocument->original_name }}</span>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-doc-remove" data-slot="report">إزالة</button>
                                            </div>
                                        @else
                                            <span class="text-muted">لم يُرفع تقرير طبي بعد.</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-p-profile">
                        <div class="wd-panel">
                            <h2 class="wd-panel-title mb-3"><i class="bi bi-heart-pulse-fill text-wd ms-1"></i> البيانات الشخصية والحالة الصحية</h2>
                            <form id="pProfileForm">
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="form-label">الاسم بالكامل</label><input type="text" class="form-control" name="name" value="{{ $patient->name }}" required></div>
                                    <div class="col-md-6"><label class="form-label">رقم الموبايل</label><input type="text" class="form-control bg-light" value="{{ $patient->phone }}" readonly></div>
                                    <div class="col-md-4"><label class="form-label">الرقم القومي</label><input type="text" class="form-control text-end" name="national_id" dir="ltr" maxlength="14" value="{{ $patient->national_id }}"></div>
                                    <div class="col-md-4">
                                        <label class="form-label">فصيلة الدم</label>
                                        <select class="form-select" name="blood_type">
                                            <option value="">غير محددة</option>
                                            @foreach($bloodTypes as $type)
                                                <option value="{{ $type }}" {{ $patient->blood_type === $type ? 'selected' : '' }}>{{ $type }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">المحافظة</label>
                                        <select class="form-select" name="city_id">
                                            <option value="">اختر المحافظة...</option>
                                            @foreach($cities as $city)
                                                <option value="{{ $city->id }}" {{ $patient->city_id === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6"><label class="form-label">العنوان</label><input type="text" class="form-control" name="address" value="{{ $patient->address }}"></div>
                                    <div class="col-md-6"><label class="form-label">المستشفى المعالج</label><input type="text" class="form-control" name="hospital" value="{{ $patient->hospital }}"></div>
                                    <div class="col-12">
                                        <label class="form-label d-block mb-2">الأمراض المزمنة</label>
                                        <div class="wd-check-grid">
                                            @foreach($conditions as $condition)
                                                <label class="wd-check-chip">
                                                    <input type="checkbox" name="chronic_condition_ids[]" value="{{ $condition->id }}" {{ in_array($condition->id, $selectedConditions, true) ? 'checked' : '' }}>
                                                    <span>{{ $condition->label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label d-block mb-2">المشتقات المعتادة</label>
                                        <div class="wd-check-grid">
                                            @foreach($products as $product)
                                                <label class="wd-check-chip">
                                                    <input type="checkbox" name="default_product_ids[]" value="{{ $product->id }}" {{ in_array($product->id, $defaultProductIds, true) ? 'checked' : '' }}>
                                                    <span>{{ $product->short_label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="col-12 pt-2">
                                        <button type="submit" class="btn btn-wd px-5 py-2"><i class="bi bi-save ms-1"></i> حفظ التغييرات</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    @endif

    <x-rating-modal
        id="rateBankModal"
        form-id="rateBankForm"
        title="تقييم بنك الدم"
        booking-input-id="rateBookingId"
        code-span-id="rateCodeLabel"
        submit-text="إرسال التقييم"
    />
@endsection

@push('scripts')
<script>
$('input[name="authTab"]').on('change', function () {
    const isReg = $(this).val() === 'register';
    $('#pLoginWrap').toggleClass('d-none', isReg);
    $('#pRegisterWrap').toggleClass('d-none', !isReg);
});

$('#pLoginForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('site.login')) }}, $(this).serialize())
        .done(function (res) { window.location.href = res.data.redirect; })
        .fail(function (xhr) {
            const msg = xhr.responseJSON?.message || (xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat()[0] : 'فشل تسجيل الدخول');
            $('#pLoginError').text(msg).removeClass('d-none');
        });
});

$('#pRegisterForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('site.register')) }}, $(this).serialize())
        .done(function (res) { window.location.href = res.data.redirect; })
        .fail(function (xhr) {
            const msg = xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat()[0] : 'برجاء مراجعة البيانات';
            $('#pRegError').text(msg).removeClass('d-none');
        });
});

$('#pProfileForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('site.account.update')) }}, $(this).serialize())
        .done(function (res) { wdToast(res.message); })
        .fail(function () { wdToast('تعذر حفظ التغييرات، تأكد من البيانات', 'error'); });
});

$('.js-doc-upload').on('change', function () {
    const file = this.files[0];
    if (!file) return;
    const slot = $(this).data('slot');
    const data = new FormData();
    data.append('slot', slot);
    data.append('file', file);
    $.ajax({
        url: {{ Js::from(route('site.documents.store')) }},
        method: 'POST',
        data: data,
        processData: false,
        contentType: false
    }).done(function (res) {
        wdToast(res.message);
        $('#doc-preview-' + slot).html(
            '<img src="' + res.data.document.url + '" class="img-thumbnail mb-2" style="max-height:160px">' +
            '<div class="small text-success"><i class="bi bi-check-circle-fill"></i> ' + $('<div>').text(res.data.document.name).html() +
            ' (مستخدم ' + res.data.document.uses_count + ' مرة)</div>'
        );
    }).fail(function () {
        wdToast('فشل رفع الصورة (الحد الأقصى 4MB)', 'error');
    });
});

$(document).on('click', '.js-doc-remove', function () {
    const slot = $(this).data('slot');
    $.ajax({
        url: "{{ url('account/documents') }}/" + slot,
        method: 'DELETE'
    }).done(function (res) {
        wdToast(res.message);
        $('#doc-preview-' + slot).html('<span class="text-muted">تمت الإزالة.</span>');
    });
});

$(document).on('click', '.js-open-rate', function () {
    $('#rateBookingId').val($(this).data('booking-id'));
    $('#rateCodeLabel').text('#' + $(this).data('code'));
    bootstrap.Modal.getOrCreateInstance(document.getElementById('rateBankModal')).show();
});

$('#rateBankForm').on('submit', function (event) {
    event.preventDefault();
    const id = $('#rateBookingId').val();
    $.post("{{ url('bookings') }}/" + id + "/rate", $(this).serialize())
        .done(function (res) {
            wdToast(res.message);
            window.location.reload();
        })
        .fail(function (xhr) {
            const msg = (xhr.responseJSON?.errors && xhr.responseJSON.errors[0]) || 'تعذر حفظ التقييم.';
            wdToast(msg, 'error');
        });
});
</script>
@endpush
