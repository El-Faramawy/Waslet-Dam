@extends('layouts.site.app')

@section('title', 'تأكيد الحجز | ' . $catalog['bank']->name)

@section('content')
    @include('layouts.site.navbar')

    <x-site.page-hero
        badge="حجز مباشر ومختلط"
        badge-icon="bi-calendar2-check-fill"
        :title="$bank->name"
        :subtitle="$bank->city?->name . ' — ' . $bank->address . ' · ' . $bank->hours"
    >
        <a href="{{ route('home') }}" class="btn btn-light text-wd px-3 py-2">
            <i class="bi bi-arrow-right ms-1"></i> العودة للبحث
        </a>
    </x-site.page-hero>

    <main class="wd-book-body">
        <div class="container">
            <div id="bookingSuccessCard" class="wd-panel text-center py-5 d-none">
                <div class="display-4 text-success mb-3"><i class="bi bi-check-circle-fill"></i></div>
                <h2 class="fw-900 mb-2">تم تأكيد حجزك بنجاح!</h2>
                <p class="text-muted mb-3">كود الاستلام الخاص بك (قدّمه عند التوجّه لبنك الدم):</p>
                <div class="h2 fw-900 font-monospace text-wd mb-3" id="confirmedCode"></div>
                <div class="mb-4 text-muted" id="confirmedTotal"></div>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('home') }}" class="btn btn-wd-light px-4">الرئيسية</a>
                    <a href="{{ route('site.my-orders') }}" class="btn btn-wd px-4">متابعة طلباتي</a>
                </div>
            </div>

            <form id="bookingForm" enctype="multipart/form-data">
                <input type="hidden" name="blood_bank_id" value="{{ $bank->id }}">

                <div class="wd-alert-medical mb-4" role="alert">
                    <div class="ic"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <h2>تنبيه هام قبل إتمام الحجز</h2>
                        <p>برجاء توفير جواب أو مستند رسمي من المستشفى يفيد احتياجك للدم أو المشتقات المطلوبة.</p>
                    </div>
                </div>

                <div class="row g-4 align-items-start">
                    <div class="col-lg-8 d-flex flex-column gap-4">
                        {{-- 1. Mixed Order Rows --}}
                        <section class="wd-panel">
                            <x-site.step-header step="1" title="تفاصيل الطلب (يمكنك اختيار أكثر من مشتق وفصيلة)" subtitle="مثال: 2 × دم A+ بخيار متبرعين + 2 × صفائح دموية بشروط وأسعار مختلفة" />

                            <div id="orderRows" class="d-flex flex-column gap-3 mb-3"></div>

                            <button type="button" class="wd-add-row-btn" id="addRowBtn">
                                <i class="bi bi-plus-circle-fill fs-5"></i>
                                <span>إضافة فصيلة أو مشتق آخر لنفس الطلب</span>
                            </button>
                        </section>

                        {{-- 2. Documents --}}
                        <section class="wd-panel">
                            <x-site.step-header step="2" title="المستندات المطلوبة" subtitle="تُفحص الصور ببصمة SHA-256 لمنع تكرار رفع نفس الصورة على السيرفر" />
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        جواب المستشفى / التقرير الطبي
                                        @if($hasSavedLetter)
                                            <span class="badge bg-success-subtle text-success me-1">محفوظ بحسابك</span>
                                        @else
                                            <span class="text-danger">*</span>
                                        @endif
                                    </label>
                                    <input type="file" name="letter_file" class="form-control" accept="image/*" {{ $hasSavedLetter ? '' : 'required' }}>
                                    @if($hasSavedLetter)
                                        <small class="text-success d-block mt-1">سيتم استخدام صورة جواب المستشفى المحفوظة تلقائياً إن لم ترفع صورة جديدة.</small>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        البطاقة الشخصية
                                        @if($hasSavedId)
                                            <span class="badge bg-success-subtle text-success me-1">محفوظة بحسابك</span>
                                        @else
                                            <span class="text-danger">*</span>
                                        @endif
                                    </label>
                                    <input type="file" name="id_file" class="form-control" accept="image/*" {{ $hasSavedId ? '' : 'required' }}>
                                    @if($hasSavedId)
                                        <small class="text-success d-block mt-1">سيتم استخدام صورة البطاقة المحفوظة تلقائياً إن لم ترفع صورة جديدة.</small>
                                    @endif
                                </div>
                            </div>
                        </section>

                        {{-- 3. Patient Info --}}
                        <section class="wd-panel">
                            <x-site.step-header step="3" title="بيانات المريض والتواصل" subtitle="تُملأ تلقائياً إذا كنت مسجّل الدخول" />
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">اسم المريض بالكامل</label>
                                    <input type="text" name="patient_name" class="form-control" value="{{ $currentPatient?->name }}" required minlength="3">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">رقم الموبايل</label>
                                    <input type="tel" name="phone" class="form-control text-end" dir="ltr" placeholder="01xxxxxxxxx" value="{{ $currentPatient?->phone }}" required maxlength="11">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">المحافظة</label>
                                    <select name="city_id" class="form-select">
                                        @foreach($cities as $city)
                                            <option value="{{ $city->id }}" {{ ($currentPatient?->city_id ?? $bank->city_id) === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">المستشفى المحوَّل إليها (اختياري)</label>
                                    <input type="text" name="hospital" class="form-control" value="{{ $currentPatient?->hospital }}">
                                </div>
                            </div>
                        </section>
                    </div>

                    {{-- Sticky Summary --}}
                    <div class="col-lg-4">
                        <div class="wd-panel sticky-top" style="top:90px">
                            <h3 class="wd-panel-title mb-3">ملخص الحجز التقديري</h3>
                            <div id="summaryLines" class="small d-flex flex-column gap-2 mb-3"></div>
                            <hr>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">إجمالي الوحدات</span>
                                <strong id="sumBags">0</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">المتبرعون المطلوبون</span>
                                <strong id="sumDonors">0</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-3 h5 fw-900">
                                <span>الإجمالي</span>
                                <span class="text-wd" id="sumAmount">0 ج</span>
                            </div>
                            <div class="small text-muted mb-3">يُعاد احتساب الأسعار والشروط والتحقق من الرصيد على السيرفر عند التأكيد.</div>
                            <button type="submit" class="btn btn-wd w-100 py-3" id="submitBookingBtn">
                                <i class="bi bi-check2-circle ms-1"></i> تأكيد الحجز الآن
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    @include('layouts.site.footer')
@endsection

@push('scripts')
    @include('Site.parts.booking-js')
@endpush
