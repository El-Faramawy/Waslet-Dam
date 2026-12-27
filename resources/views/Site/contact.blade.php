@extends('layouts.site.app')

@section('title', 'تواصل معنا | ' . (setting()->name ?: 'وصلة دم'))

@section('content')
    @include('layouts.site.navbar')

    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <span class="wd-pill mb-2">دعم على مدار الساعة</span>
                <h1 class="h2 fw-900 mb-2">تواصل مع فريق «{{ setting()->name ?: 'وصلة دم' }}»</h1>
                <p class="text-muted mx-auto" style="max-width:600px">نسعد بمساعدتك في أي استفسار يخص الحجوزات، الطلبات العاجلة، التقييمات، أو انضمام بنوك الدم والمستشفيات الجديدة.</p>
            </div>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="d-flex flex-column gap-3">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', setting()->phone ?: '19999') }}" class="wd-panel d-flex align-items-center justify-content-between gap-3 text-decoration-none">
                            <div class="d-flex align-items-start gap-3">
                                <div class="wd-stat m-0 p-0 border-0 shadow-none bg-transparent">
                                    <div class="ic"><i class="bi bi-telephone-fill"></i></div>
                                </div>
                                <div>
                                    <h2 class="h6 fw-800 mb-1 text-dark">خط الطوارئ والدعم</h2>
                                    <p class="small text-muted mb-1">متاح 24 ساعة — اضغط للاتصال المباشر</p>
                                    <span class="fw-900 text-wd fs-5 ltr d-inline-block">{{ setting()->phone ?: '19999' }}</span>
                                </div>
                            </div>
                            <button type="button" class="wd-copy-btn js-copy-phone flex-shrink-0" data-copy="{{ setting()->phone ?: '19999' }}" title="نسخ الرقم" aria-label="نسخ الرقم">
                                <i class="bi bi-copy"></i>
                            </button>
                        </a>

                        <div class="wd-panel d-flex align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="wd-stat m-0 p-0 border-0 shadow-none bg-transparent">
                                    <div class="ic" style="background:#E7F6EE;color:#1B8A5A"><i class="bi bi-whatsapp"></i></div>
                                </div>
                                <div>
                                    <h2 class="h6 fw-800 mb-1">واتساب خدمة المرضى</h2>
                                    <p class="small text-muted mb-1">رد سريع على استفسارات الحجز</p>
                                    <a href="https://wa.me/{{ whatsappNumber(setting()->phone ?: '01000000000') }}" target="_blank" class="fw-800 text-success text-decoration-none"><span class="ltr">{{ setting()->phone ?: '01000000000' }}</span></a>
                                </div>
                            </div>
                            <button type="button" class="wd-copy-btn js-copy-phone flex-shrink-0" data-copy="{{ setting()->phone ?: '01000000000' }}" title="نسخ الرقم" aria-label="نسخ الرقم">
                                <i class="bi bi-copy"></i>
                            </button>
                        </div>

                        <div class="wd-panel d-flex align-items-start gap-3">
                            <div class="wd-stat m-0 p-0 border-0 shadow-none bg-transparent">
                                <div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-envelope-fill"></i></div>
                            </div>
                            <div>
                                <h2 class="h6 fw-800 mb-1">البريد الإلكتروني</h2>
                                <p class="small text-muted mb-1">للشراكات وانضمام بنوك الدم</p>
                                <a href="mailto:{{ setting()->email ?: 'support@wasletdam.eg' }}" class="fw-800 text-primary text-decoration-none"><span class="ltr">{{ setting()->email ?: 'support@wasletdam.eg' }}</span></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="wd-panel">
                        <h2 class="wd-panel-title mb-1"><i class="bi bi-chat-dots-fill text-wd ms-1"></i> أرسل لنا رسالة</h2>
                        <p class="small text-muted mb-4">سيتواصل معك فريق خدمة العملاء في أقرب وقت ممكن.</p>

                        <div class="alert alert-success rounded-4 d-none" id="contactSuccess">
                            <i class="bi bi-check-circle-fill ms-1"></i>
                            <b>تم استلام رسالتك بنجاح!</b> رقم التذكرة: <span class="ltr fw-900" id="contactTicketId"></span>
                        </div>

                        <form id="clientContactForm" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="cName">الاسم الكامل</label>
                                    <input type="text" class="form-control" name="name" id="cName" value="{{ $currentUser?->name }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="cPhone">رقم الموبايل</label>
                                    <input type="tel" class="form-control text-end" name="phone" id="cPhone" dir="ltr" value="{{ $currentUser?->phone }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="cEmail">البريد الإلكتروني (اختياري)</label>
                                    <input type="email" class="form-control text-end" name="email" id="cEmail" dir="ltr">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="cCity">المحافظة (اختياري)</label>
                                    <select class="form-select" name="city_id" id="cCity">
                                        <option value="">اختر المحافظة...</option>
                                        @foreach($cities as $city)
                                            <option value="{{ $city->id }}" {{ $currentUser?->city_id === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="cTopic">موضوع الرسالة</label>
                                    <select class="form-select" name="subject" id="cTopic">
                                        <option value="استفسار عن حجز">استفسار عن حجز</option>
                                        <option value="طلب عاجل / طوارئ">طلب عاجل / طوارئ</option>
                                        <option value="شكوى أو تقييم">شكوى أو تقييم</option>
                                        <option value="انضمام بنك دم جديد">انضمام بنك دم جديد</option>
                                        <option value="مشكلة تقنية">مشكلة تقنية</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="cMessage">تفاصيل الرسالة</label>
                                    <textarea class="form-control" name="message" id="cMessage" rows="5" required placeholder="اكتب رسالتك أو استفسارك بالتفصيل..."></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-wd px-5 py-2" id="contactSubmitBtn">
                                        <i class="bi bi-send-fill ms-1"></i> إرسال الرسالة
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('layouts.site.footer')
@endsection

@push('scripts')
    @include('Site.parts.contact-js')
@endpush
