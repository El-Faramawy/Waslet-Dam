@extends('layouts.bank.app')

@section('title', 'تواصل معنا والدعم')
@section('page_title', 'تواصل معنا والدعم')
@section('page_icon', 'bi-headset')

@section('content')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="d-flex flex-column gap-3">
                <div class="wd-panel">
                    <h2 class="wd-panel-title mb-3"><i class="bi bi-headset text-wd ms-1"></i> قنوات الدعم الفني لبنوك الدم</h2>
                    <div class="d-flex flex-column gap-3">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', setting()->phone ?: '19999') }}" class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-4 bg-light border text-decoration-none">
                            <div class="d-flex align-items-center gap-3">
                                <span class="wd-notif-page-ic"><i class="bi bi-telephone-fill"></i></span>
                                <div>
                                    <div class="small text-muted fw-bold">الخط الساخن للدعم (24/7) — اضغط للاتصال</div>
                                    <span class="fw-900 text-wd fs-5 ltr d-inline-block">{{ setting()->phone ?: '19999' }}</span>
                                </div>
                            </div>
                            <button type="button" class="wd-copy-btn js-copy-phone flex-shrink-0" data-copy="{{ setting()->phone ?: '19999' }}" title="نسخ الرقم" aria-label="نسخ الرقم">
                                <i class="bi bi-copy"></i>
                            </button>
                        </a>
                        <div class="d-flex align-items-center justify-content-between gap-3 p-3 rounded-4 bg-light border">
                            <div class="d-flex align-items-center gap-3">
                                <span class="wd-notif-page-ic selected"><i class="bi bi-whatsapp"></i></span>
                                <div>
                                    <div class="small text-muted fw-bold">واتساب الشركاء والمستشفيات</div>
                                    <a href="https://wa.me/{{ whatsappNumber(setting()->phone ?: '01000000000') }}" target="_blank" class="fw-800 text-success text-decoration-none"><span class="ltr">{{ setting()->phone ?: '01000000000' }}</span></a>
                                </div>
                            </div>
                            <button type="button" class="wd-copy-btn js-copy-phone flex-shrink-0" data-copy="{{ setting()->phone ?: '01000000000' }}" title="نسخ الرقم" aria-label="نسخ الرقم">
                                <i class="bi bi-copy"></i>
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-3 p-3 rounded-4 bg-light border">
                            <span class="wd-notif-page-ic new_booking"><i class="bi bi-envelope-fill"></i></span>
                            <div>
                                <div class="small text-muted fw-bold">بريد إدارة المنصة</div>
                                <a href="mailto:{{ setting()->email ?: 'banks@wasletdam.eg' }}" class="fw-800 text-primary text-decoration-none"><span class="ltr">{{ setting()->email ?: 'banks@wasletdam.eg' }}</span></a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="wd-panel">
                    <h2 class="wd-panel-title mb-3"><i class="bi bi-clock-history text-wd ms-1"></i> سجل رسائل البنك المرسلة ({{ $tickets->count() }})</h2>
                    <div class="d-flex flex-column gap-2">
                        @forelse($tickets as $ticket)
                            <div class="p-3 rounded-4 border bg-light small">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <b class="ltr text-wd font-monospace">{{ $ticket->code }}</b>
                                    <div class="d-flex gap-1">
                                        <span class="wd-chip py-0 px-2 {{ $ticket->priority === 'urgent' ? 'red' : '' }}">{{ $ticket->priority === 'urgent' ? 'عاجلة' : 'عادية' }}</span>
                                        <span class="badge {{ $ticket->is_read ? 'bg-success' : 'bg-warning text-dark' }}">{{ $ticket->is_read ? 'تمت المراجعة' : 'جديدة' }}</span>
                                    </div>
                                </div>
                                <div class="fw-bold mb-1">{{ $ticket->subject }}</div>
                                <div class="text-muted">{{ $ticket->message }}</div>
                                @if($ticket->notes)
                                    <div class="mt-2 p-2 rounded bg-white border small"><strong>رد الإدارة:</strong> {{ $ticket->notes }}</div>
                                @endif
                                <div class="small text-muted mt-1">{{ $ticket->created_at?->diffForHumans() }}</div>
                            </div>
                        @empty
                            <div class="text-center text-muted small py-3">لم يتم إرسال تذاكر دعم بعد.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="wd-panel">
                <h2 class="wd-panel-title mb-1"><i class="bi bi-send-fill text-wd ms-1"></i> فتح تذكرة دعم أو التواصل مع الإدارة</h2>
                <p class="small text-muted mb-4">أرسل استفسارك أو بلاغك الفني وسيتم متابعته فوراً من فريق إدارة المنصة.</p>

                <form id="ticketForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">موضوع التذكرة</label>
                            <select name="subject" class="form-select" required>
                                <option value="مشكلة تقنية في اللوحة">مشكلة تقنية في اللوحة</option>
                                <option value="مراجعة تقييم عميل">مراجعة تقييم عميل</option>
                                <option value="استفسار عن الطلبات أو التقارير">استفسار عن الطلبات أو التقارير</option>
                                <option value="تعديل بيانات المستشفى الرسمية">تعديل بيانات المستشفى الرسمية</option>
                                <option value="اقتراح تطوير">اقتراح تطوير</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الأولوية</label>
                            <select name="priority" class="form-select">
                                <option value="normal">عادية</option>
                                <option value="urgent">عاجلة</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">التفاصيل</label>
                            <textarea name="message" class="form-control" rows="6" required placeholder="اشرح المشكلة أو الاستفسار بالتفصيل (ويمكنك ذكر رقم الحجز إن وجد)..."></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-wd px-5 py-2">
                                <i class="bi bi-send-check-fill ms-1"></i> إرسال لإدارة المنصة
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.contact-js')
@endpush
