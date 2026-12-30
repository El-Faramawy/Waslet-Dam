@extends('layouts.site.app')

@section('title', 'طلب لكل بنوك الدم | ' . (setting()->name ?: 'وصلة دم'))

@section('content')
    @include('layouts.site.navbar')

    <x-site.page-hero
        badge="نظام العروض الفوري (مثل أوبر)"
        badge-icon="bi-broadcast"
        :title="$tracked ? 'متابعة الطلب #' . $tracked->code : 'اطلب من كل بنوك الدم القريبة'"
        subtitle="1) أرسل طلبك ← 2) البنوك المؤهلة ترسل عروض القبول ← 3) اختر العرض الأنسب لك"
    >
        @if($tracked)
            <a href="{{ route('site.request') }}" class="btn btn-light text-wd px-3 py-2">
                <i class="bi bi-plus-circle-fill ms-1"></i> طلب جديد
            </a>
        @endif
    </x-site.page-hero>

    <main class="wd-book-body">
        <div class="container">
            @if($tracked)
                {{-- Tracking & Offers View --}}
                <div class="wd-panel mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="wd-panel-title mb-1">الطلب <span class="font-monospace text-wd">#{{ $tracked->code }}</span></h2>
                            <div class="small text-muted">
                                {{ $tracked->city?->name }} ·
                                {{ $tracked->urgency === 'urgent' ? 'حالة طارئة / عاجل' : 'طلب عادي' }} ·
                                الحالة: <x-status-badge :status="$tracked->status" />
                            </div>
                        </div>
                        @if($tracked->booking)
                            <span class="badge bg-success fs-6 px-3 py-2">تم التأكيد: {{ $tracked->booking->code }}</span>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        @foreach($tracked->items as $item)
                            <span class="badge bg-danger-subtle text-danger fs-6 px-3 py-2">
                                {{ $item->bags }} × {{ $item->bloodProduct?->short_label }} ({{ $item->blood_type }})
                            </span>
                        @endforeach
                    </div>

                    @if($tracked->booking && $tracked->booking->bloodBank)
                        <div class="mt-3 p-3 rounded-4 bg-success-subtle border border-success-subtle">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div>
                                    <div class="small text-success fw-800 mb-1">
                                        <i class="bi bi-patch-check-fill ms-1"></i> تفاصيل بنك الدم المعتمد للاستلام
                                    </div>
                                    <div class="fw-900 text-dark fs-6 mb-1">{{ $tracked->booking->bloodBank->name }}</div>
                                    <div class="small text-muted d-flex flex-wrap gap-3">
                                        <span><i class="bi bi-geo-alt-fill text-wd ms-1"></i>{{ $tracked->booking->bloodBank->city?->name }} — {{ $tracked->booking->bloodBank->address }}</span>
                                        <span><i class="bi bi-clock-fill text-wd ms-1"></i>{{ $tracked->booking->bloodBank->hours }}</span>
                                    </div>
                                    <div class="mt-1">
                                        <x-phone-copy :phone="$tracked->booking->bloodBank->phone" link-class="fw-bold text-wd text-decoration-none d-inline-flex align-items-center gap-1 small" />
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="https://www.google.com/maps?q={{ $tracked->booking->bloodBank->lat ?? $tracked->booking->bloodBank->city?->lat }},{{ $tracked->booking->bloodBank->lng ?? $tracked->booking->bloodBank->city?->lng }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-wd px-3">
                                        <i class="bi bi-map-fill ms-1"></i> فتح الموقع على الخريطة
                                    </a>
                                    <a href="{{ route('site.my-orders') }}" class="btn btn-sm btn-light border fw-bold px-3">
                                        <i class="bi bi-card-checklist ms-1"></i> متابعة في طلباتي
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h3 class="h5 fw-900 mb-0">عروض بنوك الدم (<span id="offersCount">{{ count($trackedOffers) }}</span>)</h3>
                    @if($tracked->status === 'open')
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-light border js-toggle-sound" title="تفعيل/كتم صوت التنبيهات">
                                <i class="bi bi-volume-up-fill text-wd"></i>
                            </button>
                            <span class="badge bg-success-subtle text-success px-3 py-2 fw-bold">
                                <i class="bi bi-broadcast ms-1"></i> يتم تحديث العروض تلقائياً فور وصولها
                            </span>
                        </div>
                    @endif
                </div>
                <div class="row g-3" id="offersGrid"></div>

                <div class="modal fade" id="bankInfoModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="wd-modal-head d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="modal-title fw-800 mb-1" id="biName">تفاصيل بنك الدم</h5>
                                    <div class="small opacity-75" id="biSub"></div>
                                </div>
                                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                            </div>
                            <div class="modal-body p-4" id="biBody"></div>
                            <div class="modal-footer border-0 px-4 pb-4 pt-0 d-flex flex-wrap justify-content-between gap-2">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">إغلاق</button>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="#" class="btn btn-wd-outline d-none" id="biCallLink">
                                        <i class="bi bi-telephone-fill ms-1"></i> اتصال مباشر
                                    </a>
                                    <a href="#" target="_blank" rel="noopener" class="btn btn-wd" id="biMapLink">
                                        <i class="bi bi-geo-alt-fill ms-1"></i> فتح الموقع على الخريطة
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                {{-- Create Broadcast Request View --}}
                <form id="requestForm" enctype="multipart/form-data">
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-8 d-flex flex-column gap-4">
                            <section class="wd-panel">
                                <x-site.step-header step="1" title="المشتقات والفصائل المطلوبة" subtitle="أضف كل الاحتياجات في طلب واحد موحّد" />
                                <div id="reqRows" class="d-flex flex-column gap-2 mb-3"></div>
                                <button type="button" class="wd-add-row-btn" id="reqAddRowBtn">
                                    <i class="bi bi-plus-circle-fill"></i> إضافة مشتق أو فصيلة أخرى
                                </button>
                            </section>

                            <section class="wd-panel">
                                <x-site.step-header step="2" title="الموقع والنطاق ودرجة الاستعجال" subtitle="نطابق طلبك تلقائياً مع البنوك التي تغطي محافظتك أو نطاق GPS" />
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">المحافظة</label>
                                        <select name="city_id" class="form-select" required>
                                            <option value="">اختر المحافظة...</option>
                                            @foreach($cities as $city)
                                                <option value="{{ $city->id }}" {{ $currentPatient?->city_id === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-end gap-2">
                                        <input type="hidden" name="lat" id="reqLat">
                                        <input type="hidden" name="lng" id="reqLng">
                                        <button type="button" class="btn btn-wd-outline w-100" id="reqGpsBtn">
                                            <i class="bi bi-geo-alt-fill ms-1"></i> تحديد موقعي الحالي (GPS)
                                        </button>
                                    </div>
                                    <div class="col-12 small text-success d-none" id="gpsStatus"></div>
                                    <div class="col-12">
                                        <label class="form-label d-block">درجة الاستعجال</label>
                                        <div class="wd-segment" style="max-width:420px">
                                            <input type="radio" class="btn-check" name="urgency" id="urgNormal" value="normal" checked>
                                            <label class="btn py-2" for="urgNormal">طلب عادي</label>
                                            <input type="radio" class="btn-check" name="urgency" id="urgUrgent" value="urgent">
                                            <label class="btn py-2" for="urgUrgent">حالة طارئة / عاجل</label>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section class="wd-panel">
                                <x-site.step-header step="3" title="المستندات وبيانات التواصل" subtitle="تُفحص الصور ببصمة SHA-256 لمنع تكرار رفع نفس الصورة على السيرفر" />
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="form-label">الاسم بالكامل <span class="text-danger">*</span></label><input type="text" name="patient_name" class="form-control" value="{{ $currentPatient?->name }}" required minlength="3"></div>
                                    <div class="col-md-6"><label class="form-label">رقم الموبايل <span class="text-danger">*</span></label><input type="tel" name="phone" class="form-control text-end" dir="ltr" placeholder="01xxxxxxxxx" value="{{ $currentPatient?->phone }}" required maxlength="11"></div>
                                    <div class="col-md-12"><label class="form-label">المستشفى المحوَّل إليها (اختياري)</label><input type="text" name="hospital" class="form-control" value="{{ $currentPatient?->hospital }}"></div>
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
                        </div>

                        <div class="col-lg-4">
                            <div class="wd-panel sticky-top" style="top:90px">
                                <h3 class="wd-panel-title mb-2">إرسال الطلب الموحّد</h3>
                                <p class="small text-muted mb-3">سيصل إشعار فوري لجميع بنوك الدم المؤهلة في نطاقك ولديها الرصيد المطلوب.</p>
                                <button type="submit" class="btn btn-wd w-100 py-3" id="submitReqBtn">
                                    <i class="bi bi-broadcast ms-1"></i> إرسال الطلب لكل البنوك المتاحة
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </main>

    @include('layouts.site.footer')
@endsection

@push('scripts')
    @include('Site.parts.request-js')
@endpush
