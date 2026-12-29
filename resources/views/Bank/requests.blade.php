@extends('layouts.bank.app')

@section('title', 'الطلبات الجديدة')
@section('page_title', 'الطلبات الجديدة (بث المرضى القريبين)')
@section('page_icon', 'bi-broadcast')

@section('content')
    <div class="wd-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h2 class="wd-panel-title">
                    <i class="bi bi-broadcast text-wd ms-1"></i> الطلبات الجديدة المطابقة لنطاقك ورصيدك
                    <span class="badge bg-success-subtle text-success small fw-bold me-2"><i class="bi bi-arrow-repeat ms-1"></i> تحديث تلقائي</span>
                </h2>
                <small class="text-muted">اختر الخيارات المتاحة وعدّل سعر كل كيس إن لزم، ثم أرسل العرض ليختار المريض الأنسب له</small>
            </div>
            <select class="form-select form-select-sm wd-filter-select-wide" id="reqFilter" aria-label="تصفية الطلبات">
                <option value="all">كل الطلبات ({{ $entries->count() }})</option>
                <option value="new">طلبات جديدة متاحة</option>
                <option value="offered">عروض مرسلة بانتظار المريض</option>
                <option value="declined">طلبات تم الاعتذار عنها</option>
            </select>
        </div>

        <div class="row g-3" id="requestsGrid">
            @forelse($entries as $entry)
                <div class="col-md-6 js-req-card" data-state="{{ $entry['state_key'] }}">
                    <div class="border rounded-4 p-3 h-100 d-flex flex-column bg-white shadow-sm">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="fw-900 mb-0 font-monospace text-wd">#{{ $entry['request']->code }}</h6>
                                    <span class="badge {{ $entry['request']->urgency === 'urgent' ? 'bg-danger' : 'bg-secondary' }}">
                                        {{ $entry['request']->urgency === 'urgent' ? 'حالة طارئة / عاجل' : 'طلب عادي' }}
                                    </span>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    {{ $entry['request']->patient_name }} · <span dir="ltr">{{ $entry['masked_phone'] }}</span> · {{ $entry['request']->created_at?->diffForHumans() }}
                                </small>
                            </div>
                            @if($entry['my_offer'])
                                <x-status-badge :status="$entry['my_offer']->status" />
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-2">
                            @foreach($entry['request']->items as $item)
                                <span class="wd-chip red py-1 px-2 small">{{ $item->bags }} × {{ $item->bloodProduct?->short_label }} (<span class="ltr">{{ $item->blood_type }}</span>)</span>
                            @endforeach
                        </div>

                        <div class="small text-muted mb-3">
                            <i class="bi bi-geo-alt-fill text-wd ms-1"></i> {{ $entry['request']->city?->name ?? 'موقع GPS' }}
                            @if($entry['request']->hospital) · <i class="bi bi-hospital ms-1"></i> {{ $entry['request']->hospital }} @endif
                        </div>

                        <div class="mt-auto pt-2 border-top d-flex flex-wrap align-items-center gap-2">
                            @if($entry['has_docs'])
                                <button type="button"
                                        class="btn btn-sm btn-light border js-view-req-docs"
                                        data-code="{{ $entry['request']->code }}"
                                        data-patient="{{ $entry['request']->patient_name }}"
                                        data-letter="{{ $entry['letter_url'] }}"
                                        data-id-doc="{{ $entry['id_url'] }}">
                                    <i class="bi bi-file-earmark-medical ms-1"></i> المستندات
                                </button>
                            @endif

                            @if($entry['state_key'] === 'new')
                                <button type="button" class="btn btn-sm btn-wd js-open-offer" data-id="{{ $entry['request']->id }}" data-code="{{ $entry['request']->code }}">
                                    <i class="bi bi-check2-circle ms-1"></i> قبول وإرسال عرض
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary js-decline" data-id="{{ $entry['request']->id }}">اعتذار</button>
                            @elseif($entry['my_offer']?->status === 'offered')
                                <span class="small text-primary fw-bold"><i class="bi bi-clock ms-1"></i> التجهيز: {{ $entry['my_offer']->eta_minutes }} دقيقة</span>
                                <button type="button" class="btn btn-sm btn-wd-outline js-open-offer" data-id="{{ $entry['request']->id }}" data-code="{{ $entry['request']->code }}">
                                    <i class="bi bi-pencil-square ms-1"></i> تعديل العرض
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger me-auto js-withdraw" data-id="{{ $entry['request']->id }}">سحب العرض</button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                        لا توجد طلبات جديدة مطابقة لنطاقك ورصيدك حالياً.
                    </div>
                </div>
            @endforelse
        </div>
    </div>

    <div class="modal fade" id="reqDocsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="wd-modal-head d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="modal-title fw-800 mb-1">مستندات الطلب <span id="rdCode" class="font-monospace"></span></h5>
                        <div class="small opacity-75" id="rdPatient"></div>
                    </div>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="fw-800 small mb-2"><i class="bi bi-file-earmark-medical-fill text-wd ms-1"></i> جواب المستشفى</div>
                            <div id="rdLetterWrap" class="wd-doc-frame text-center p-2"></div>
                        </div>
                        <div class="col-md-6">
                            <div class="fw-800 small mb-2"><i class="bi bi-person-vcard-fill text-wd ms-1"></i> البطاقة الشخصية</div>
                            <div id="rdIdWrap" class="wd-doc-frame text-center p-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="offerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="wd-modal-head d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="modal-title fw-800 mb-1"><i class="bi bi-check2-circle ms-1"></i> قبول الطلب وإرسال عرض <span id="offerCode" class="font-monospace"></span></h5>
                        <div class="small opacity-75">حدّد الخيارات المتاحة لكل مشتق ويمكنك تعديل سعر الكيس للطلبات العاجلة أو الخاصة</div>
                    </div>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <form id="offerForm">
                    <input type="hidden" id="offerRequestId">
                    <div class="modal-body p-4">
                        <div id="offerItemsContainer" class="d-flex flex-column gap-3 mb-3"></div>
                        <div id="offerTotalPreview" class="p-3 rounded-4 bg-light border small mb-3"></div>

                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-bold">مدة تجهيز الطلب المتوقعة</label>
                                <select name="eta_minutes" id="offerEta" class="form-select" required>
                                    <option value="15">خلال 15 دقيقة (فوري)</option>
                                    <option value="30" selected>خلال 30 دقيقة</option>
                                    <option value="60">خلال ساعة</option>
                                    <option value="120">خلال ساعتين</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fw-bold">شروط وملاحظات البنك للمريض (اختياري)</label>
                                <textarea name="note" id="offerNote" rows="2" class="form-control" placeholder="مثال: التوجه لشباك الطوارئ الدور الأرضي مع جواب المستشفى وصورة البطاقة..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-wd px-4" id="offerSubmitBtn"><i class="bi bi-send-fill ms-1"></i> إرسال الموافقة للمريض</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.requests-js')
@endpush
