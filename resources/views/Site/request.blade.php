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

                <h3 class="h5 fw-900 mb-3">عروض بنوك الدم ({{ $tracked->offers->count() }})</h3>
                <div class="row g-3">
                    @forelse($tracked->offers as $offer)
                        <div class="col-md-6">
                            <div class="wd-panel h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h4 class="h6 fw-900 mb-1">{{ $offer->bloodBank?->name }}</h4>
                                        <div class="small text-muted">{{ $offer->bloodBank?->city?->name }} · زمن التجهيز: {{ $offer->eta_minutes }} دقيقة</div>
                                    </div>
                                    <x-status-badge :status="$offer->status" />
                                </div>
                                @if($offer->note)
                                    <p class="small text-secondary mb-3">{{ $offer->note }}</p>
                                @endif
                                @if($tracked->status === 'open' && $offer->status === 'offered')
                                    <button type="button" class="btn btn-wd mt-auto js-select-offer" data-offer-id="{{ $offer->id }}">
                                        <i class="bi bi-check2-circle ms-1"></i> قبول هذا العرض وتأكيد الحجز
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="wd-panel text-center py-5">
                                <div class="display-5 text-muted mb-2"><i class="bi bi-hourglass-split"></i></div>
                                <h4 class="h6 fw-800">تم إرسال طلبك للبنوك المؤهلة</h4>
                                <p class="small text-muted mb-0">حدّث الصفحة بعد قليل للاطلاع على عروض القبول فور وصولها.</p>
                            </div>
                        </div>
                    @endforelse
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
                                <x-site.step-header step="3" title="المستندات وبيانات التواصل" subtitle="تُحفظ المستندات ببصمة SHA-256 بدون تكرار" />
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="form-label">الاسم بالكامل</label><input type="text" name="patient_name" class="form-control" value="{{ $currentPatient?->name }}" required></div>
                                    <div class="col-md-6"><label class="form-label">رقم الموبايل</label><input type="tel" name="phone" class="form-control text-end" dir="ltr" value="{{ $currentPatient?->phone }}" required maxlength="11"></div>
                                    <div class="col-md-12"><label class="form-label">المستشفى (اختياري)</label><input type="text" name="hospital" class="form-control" value="{{ $currentPatient?->hospital }}"></div>
                                    <div class="col-md-6"><label class="form-label">جواب المستشفى</label><input type="file" name="letter_file" class="form-control" accept="image/*"></div>
                                    <div class="col-md-6"><label class="form-label">البطاقة الشخصية</label><input type="file" name="id_file" class="form-control" accept="image/*"></div>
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
<script>
(function () {
    const products = {{ Js::from($products->values()) }};
    const bloodTypes = {{ Js::from($bloodTypes) }};
    const preKind = {{ Js::from($preselectKind ?? 'blood') }};
    const preType = {{ Js::from($preselectType ?? 'A+') }};
    let idx = 0;

    function buildReqRow(selectedProdCode, selectedType) {
        const i = idx++;
        const defaultProd = products.find(p => p.code === selectedProdCode) || products[0];
        const defaultType = bloodTypes.includes(selectedType) ? selectedType : 'A+';
        const prodOpts = products.map(p => '<option value="' + p.id + '"' + (defaultProd && p.id === defaultProd.id ? ' selected' : '') + '>' + $('<div>').text(p.label).html() + '</option>').join('');
        const typeOpts = bloodTypes.map(t => '<option value="' + t + '"' + (t === defaultType ? ' selected' : '') + '>' + t + '</option>').join('');
        return '<div class="row g-2 align-items-end border rounded-3 p-2 bg-light js-req-row">' +
            '<div class="col-md-5"><label class="form-label small">المشتق</label><select class="form-select" name="items[' + i + '][blood_product_id]">' + prodOpts + '</select></div>' +
            '<div class="col-5 col-md-3"><label class="form-label small">الفصيلة</label><select class="form-select" name="items[' + i + '][blood_type]">' + typeOpts + '</select></div>' +
            '<div class="col-4 col-md-2"><label class="form-label small">العدد</label><input type="number" min="1" max="20" value="1" class="form-control" name="items[' + i + '][bags]"></div>' +
            '<div class="col-3 col-md-2"><button type="button" class="btn btn-outline-danger w-100 js-del-req-row"><i class="bi bi-trash"></i></button></div>' +
            '</div>';
    }

    if ($('#reqRows').length) {
        $('#reqRows').append(buildReqRow(preKind, preType));
    }
    $('#reqAddRowBtn').on('click', function () {
        $('#reqRows').append(buildReqRow(preKind, preType));
    });
    $(document).on('click', '.js-del-req-row', function () {
        if ($('.js-req-row').length <= 1) return;
        $(this).closest('.js-req-row').remove();
    });

    $('#reqGpsBtn').on('click', function () {
        if (!navigator.geolocation) {
            wdToast('المتصفح لا يدعم GPS', 'error');
            return;
        }
        navigator.geolocation.getCurrentPosition(function (pos) {
            $('#reqLat').val(pos.coords.latitude.toFixed(6));
            $('#reqLng').val(pos.coords.longitude.toFixed(6));
            $('#gpsStatus').text('تم تحديد موقعك بنجاح عبر GPS.').removeClass('d-none');
        }, function () {
            wdToast('تعذر تحديد الموقع عبر GPS، اختر المحافظة يدوياً.', 'error');
        });
    });

    $('#requestForm').on('submit', function (event) {
        event.preventDefault();
        const $btn = $('#submitReqBtn').prop('disabled', true);
        $.ajax({
            url: {{ Js::from(route('site.request.store')) }},
            method: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false
        }).done(function (res) {
            wdToast(res.message);
            window.location.href = res.data.redirect;
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'تعذر إرسال الطلب، تأكد من البيانات.'), 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.js-select-offer', function () {
        const offerId = $(this).data('offer-id');
        const $btn = $(this).prop('disabled', true);
        $.post({{ Js::from(route('site.request.select-offer')) }}, { offer_id: offerId })
            .done(function (res) {
                wdToast(res.message);
                window.location.reload();
            })
            .fail(function (xhr) {
                wdToast(wdFirstError(xhr, 'تعذر قبول العرض.'), 'error');
                $btn.prop('disabled', false);
            });
    });
})();
</script>
@endpush
