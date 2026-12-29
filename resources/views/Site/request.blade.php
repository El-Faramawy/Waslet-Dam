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
