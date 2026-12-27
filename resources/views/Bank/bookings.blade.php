@extends('layouts.bank.app')

@section('title', 'الحجوزات والطلبات الحالية')
@section('page_title', 'الحجوزات والطلبات الحالية')
@section('page_icon', 'bi-calendar2-week-fill')

@section('content')
    <div class="wd-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 class="wd-panel-title"><i class="bi bi-calendar2-week text-wd ms-1"></i> الحجوزات والطلبات الحالية</h2>
                <small class="text-muted">راجع مستندات المريض وتفاصيل كل مشتق وخيارات المتبرعين ثم اقبل أو أكّد تسليم الطلب</small>
            </div>
            <div class="wd-filter-pills no-print" id="bookStatusPills" role="group" aria-label="تصفية سريعة بالحالة">
                <button type="button" class="btn {{ $status === '' ? 'active' : '' }}" data-status="all">الكل</button>
                <button type="button" class="btn {{ $status === 'pending' ? 'active' : '' }}" data-status="pending">قيد الانتظار</button>
                <button type="button" class="btn {{ $status === 'accepted' ? 'active' : '' }}" data-status="accepted">مقبول</button>
                <button type="button" class="btn {{ $status === 'done' ? 'active' : '' }}" data-status="done">تم التسليم</button>
                <button type="button" class="btn {{ $status === 'cancelled' ? 'active' : '' }}" data-status="cancelled">ملغي</button>
            </div>
        </div>

        <div class="wd-filter-toolbar mb-3 no-print">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label for="bookSourceFilter" class="form-label">مصدر الطلب</label>
                    <select class="form-select form-select-sm w-100" id="bookSourceFilter">
                        <option value="all" {{ $source === '' ? 'selected' : '' }}>كل المصادر</option>
                        <option value="direct" {{ $source === 'direct' ? 'selected' : '' }}>حجز مباشر</option>
                        <option value="request" {{ $source === 'request' ? 'selected' : '' }}>طلب موحّد (أوبر)</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label for="bookFilter" class="form-label">حالة الحجز</label>
                    <select class="form-select form-select-sm w-100" id="bookFilter">
                        <option value="all" {{ $status === '' ? 'selected' : '' }}>كل الحالات</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>قيد الانتظار</option>
                        <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>مقبول (بانتظار الاستلام)</option>
                        <option value="done" {{ $status === 'done' ? 'selected' : '' }}>تم التسليم</option>
                        <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>ملغي</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-6 d-flex flex-wrap justify-content-md-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border d-none" id="resetBookFilters">
                        <i class="bi bi-arrow-counterclockwise ms-1"></i> إعادة ضبط الفلاتر
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-wd-outline">
                        <i class="bi bi-printer-fill ms-1"></i> طباعة الجدول
                    </button>
                </div>
            </div>
        </div>

        <div id="bookingsDT"></div>
    </div>

    <div class="modal fade" id="docsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="wd-modal-head d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="modal-title fw-800 mb-1" id="docsModalTitle">مستندات طلب الحجز</h5>
                        <div class="small opacity-75" id="docsModalSub"></div>
                    </div>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="fw-800 small mb-2"><i class="bi bi-file-earmark-medical-fill text-wd ms-1"></i> جواب المستشفى / المستند الطبي</div>
                            <div class="wd-doc-frame text-center p-2" id="previewLetterWrap"></div>
                        </div>
                        <div class="col-md-6">
                            <div class="fw-800 small mb-2"><i class="bi bi-person-vcard-fill text-wd ms-1"></i> البطاقة الشخصية</div>
                            <div class="wd-doc-frame text-center p-2" id="previewIdWrap"></div>
                        </div>
                    </div>
                    <div class="p-3 rounded-4 bg-light small" id="docsModalOrderInfo"></div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="ratePatientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="wd-modal-head d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="modal-title fw-800 mb-1"><i class="bi bi-star-fill text-warning ms-1"></i> تقييم العميل <span id="rateCode" class="font-monospace"></span></h5>
                        <div class="small opacity-75">بعد إتمام التسليم</div>
                    </div>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <form id="rateForm">
                    <input type="hidden" id="rateBookingId">
                    <input type="hidden" name="score" id="ratingScoreVal" value="5">
                    <div class="modal-body p-4 text-center">
                        <div class="wd-rating-lock mb-3 text-start">
                            <i class="bi bi-shield-lock-fill text-wd ms-1"></i>
                            <b>تقييم سري لمدة 24 ساعة:</b> لن يرى العميل تقييمك ولن ترى تقييمه إلا بعد مرور 24 ساعة من إتمام التسليم.
                        </div>
                        <div class="small fw-bold text-muted mb-2">اختر التقييم من 1 إلى 5 نجوم</div>
                        <div class="wd-star-picker mb-3" id="bankStarPicker" role="radiogroup">
                            @for($star = 1; $star <= 5; $star++)
                                <button type="button" class="wd-star-btn active" data-val="{{ $star }}"><i class="bi bi-star-fill"></i></button>
                            @endfor
                        </div>
                        <div class="text-start">
                            <label class="form-label small">ملاحظة / تعليق قصير (اختياري)</label>
                            <textarea name="comment" class="form-control" rows="3" maxlength="300" placeholder="مثال: التزم بموعد الاستلام وأحضر كامل المستندات المطلوبة..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-wd px-4"><i class="bi bi-send-check-fill ms-1"></i> إرسال التقييم السري</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.bookings-js')
@endpush
