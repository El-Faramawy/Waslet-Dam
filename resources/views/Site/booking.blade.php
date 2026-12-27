@extends('layouts.site.app')

@section('title', 'تأكيد الحجز | ' . $catalog['bank']->name)

@section('content')
    @include('layouts.site.navbar')

    @php
        $bank = $catalog['bank'];
        $products = $catalog['products'];
        $hasSavedId = $currentPatient?->id_document_id !== null;
    @endphp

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
                    <a href="{{ route('site.account') }}" class="btn btn-wd px-4">متابعة طلباتي</a>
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
                                    <label class="form-label fw-bold">جواب المستشفى / التقرير الطبي</label>
                                    <input type="file" name="letter_file" class="form-control" accept="image/*">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">
                                        البطاقة الشخصية
                                        @if($hasSavedId)
                                            <span class="badge bg-success-subtle text-success me-1">محفوظة بحسابك</span>
                                        @endif
                                    </label>
                                    <input type="file" name="id_file" class="form-control" accept="image/*">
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
<script>
(function () {
    const products = {{ Js::from($products->values()) }};
    const bloodTypes = {{ Js::from($bloodTypes) }};
    const stocks = {{ Js::from($catalog['stocks']) }};
    const tiers = {{ Js::from($catalog['tiers']) }};
    const typePrices = {{ Js::from($catalog['type_prices']) }};
    const typeRules = {{ Js::from($catalog['type_rules']) }};
    const defaultTerms = {{ Js::from($bank->terms_text ?? '') }};
    const preKind = {{ Js::from($preselectKind) }};
    const preType = {{ Js::from($preselectType) }};
    let rowIndex = 0;

    function findProduct(id) {
        return products.find(p => Number(p.id) === Number(id)) || products[0];
    }

    function escapeHtml(text) {
        return $('<div>').text(String(text || '')).html();
    }

    function buildRow(prodId, bType) {
        const idx = rowIndex++;
        const prodOpts = products.map(p =>
            '<option value="' + p.id + '" ' + (Number(p.id) === Number(prodId) ? 'selected' : '') + '>' + escapeHtml(p.label) + '</option>'
        ).join('');
        const typeOpts = bloodTypes.map(t =>
            '<option value="' + t + '" ' + (t === bType ? 'selected' : '') + '>' + t + '</option>'
        ).join('');

        return '<div class="border rounded-4 p-3 bg-light js-order-row" data-idx="' + idx + '">' +
            '<div class="row g-2 align-items-end">' +
            '<div class="col-md-5"><label class="form-label small">المشتق</label>' +
            '<select class="form-select js-row-prod" name="items[' + idx + '][blood_product_id]">' + prodOpts + '</select></div>' +
            '<div class="col-6 col-md-3"><label class="form-label small">الفصيلة</label>' +
            '<select class="form-select js-row-type" name="items[' + idx + '][blood_type]">' + typeOpts + '</select></div>' +
            '<div class="col-4 col-md-2"><label class="form-label small">العدد</label>' +
            '<input type="number" min="1" max="20" value="1" class="form-control js-row-bags" name="items[' + idx + '][bags]"></div>' +
            '<div class="col-2 col-md-2 text-end">' +
            '<button type="button" class="btn btn-outline-danger w-100 js-remove-row" title="حذف"><i class="bi bi-trash"></i></button></div>' +
            '<div class="col-12 mt-2 js-row-tiers"></div>' +
            '<div class="col-12 small text-muted js-row-meta"></div>' +
            '</div></div>';
    }

    function refreshRow($row) {
        const prodId = $row.find('.js-row-prod').val();
        const bType = $row.find('.js-row-type').val();
        const idx = $row.data('idx');
        const avail = Number((stocks[prodId] && stocks[prodId][bType]) || 0);
        const rule = (typeRules[prodId] && typeRules[prodId][bType]) || null;
        let rowTiers = (tiers[prodId] || []).slice();
        if (rule && Array.isArray(rule.allowed_tier_ids) && rule.allowed_tier_ids.length) {
            rowTiers = rowTiers.filter(t => rule.allowed_tier_ids.includes(t.id));
        }

        const prevTier = Number($row.find('.js-row-tier:checked').val() || 0);
        const tierHtml = rowTiers.length ? rowTiers.map((t, i) => {
            const checked = prevTier ? (t.id === prevTier) : (i === 0);
            const unitP = (typePrices[prodId] && typePrices[prodId][bType]) ? typePrices[prodId][bType] : t.price_per_bag;
            return '<label class="btn btn-sm ' + (checked ? 'btn-danger' : 'btn-outline-secondary') + ' me-1 mb-1">' +
                '<input type="radio" class="btn-check js-row-tier" name="items[' + idx + '][tier_id]" value="' + t.id + '"' +
                ' data-price="' + unitP + '" data-donors="' + t.donors_per_bag + '" data-title="' + escapeHtml(t.title) + '"' +
                (checked ? ' checked' : '') + '>' +
                escapeHtml(t.title) + ' — ' + unitP + ' ج' +
                (t.donors_per_bag > 0 ? ' (' + t.donors_per_bag + ' متبرع/كيس)' : '') +
                '</label>';
        }).join('') : '<span class="badge bg-secondary">السعر الأساسي فقط</span>';

        $row.find('.js-row-tiers').html(tierHtml);
        const term = (rule && rule.term) ? rule.term : defaultTerms;
        $row.find('.js-row-meta').html(
            '<span class="badge ' + (avail > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger') + ' me-1">المتاح: ' + avail + '</span>' +
            (term ? '<span><i class="bi bi-info-circle ms-1"></i>' + escapeHtml(term) + '</span>' : '')
        );
        updateSummary();
    }

    function updateSummary() {
        let totalBags = 0, totalDonors = 0, totalAmount = 0;
        const lines = [];
        $('.js-order-row').each(function () {
            const $row = $(this);
            const prod = findProduct($row.find('.js-row-prod').val());
            const bType = $row.find('.js-row-type').val();
            const bags = Math.max(1, Number($row.find('.js-row-bags').val() || 1));
            const $tier = $row.find('.js-row-tier:checked');
            const customP = (typePrices[prod.id] && typePrices[prod.id][bType]) ? Number(typePrices[prod.id][bType]) : 0;
            const unitPrice = $tier.length ? Number($tier.data('price')) : (customP || Number(prod.base_price));
            const donors = $tier.length ? Number($tier.data('donors')) * bags : 0;
            const sub = unitPrice * bags;

            totalBags += bags;
            totalDonors += donors;
            totalAmount += sub;
            lines.push('<div class="d-flex justify-content-between"><span>' + bags + ' × ' + escapeHtml(prod.short_label) + ' ' + bType + '</span><strong>' + sub.toLocaleString('ar-EG') + ' ج</strong></div>');
        });
        $('#summaryLines').html(lines.join(''));
        $('#sumBags').text(totalBags);
        $('#sumDonors').text(totalDonors);
        $('#sumAmount').text(totalAmount.toLocaleString('ar-EG') + ' ج');
    }

    const startProd = products.find(p => p.code === preKind) || products[0];
    $('#orderRows').append(buildRow(startProd.id, bloodTypes.includes(preType) ? preType : 'A+'));
    refreshRow($('.js-order-row').first());

    $('#addRowBtn').on('click', function () {
        const $newRow = $(buildRow(products[0].id, 'O+'));
        $('#orderRows').append($newRow);
        refreshRow($newRow);
    });

    $(document).on('change', '.js-row-prod, .js-row-type', function () {
        refreshRow($(this).closest('.js-order-row'));
    });
    $(document).on('change', '.js-row-tier', function () {
        const $wrap = $(this).closest('.js-row-tiers');
        $wrap.find('label').removeClass('btn-danger').addClass('btn-outline-secondary');
        $(this).closest('label').removeClass('btn-outline-secondary').addClass('btn-danger');
        updateSummary();
    });
    $(document).on('input', '.js-row-bags', updateSummary);
    $(document).on('click', '.js-remove-row', function () {
        if ($('.js-order-row').length <= 1) {
            wdToast('يجب أن يحتوي الطلب على بند واحد على الأقل', 'error');
            return;
        }
        $(this).closest('.js-order-row').remove();
        updateSummary();
    });

    $('#bookingForm').on('submit', function (event) {
        event.preventDefault();
        const $btn = $('#submitBookingBtn').prop('disabled', true);
        const formData = new FormData(this);
        $.ajax({
            url: {{ Js::from(route('site.booking.store')) }},
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).done(function (res) {
            $('#confirmedCode').text(res.data.code);
            $('#confirmedTotal').text('الإجمالي المعتمد: ' + Number(res.data.total_amount).toLocaleString('ar-EG') + ' ج');
            $('#bookingForm').addClass('d-none');
            $('#bookingSuccessCard').removeClass('d-none');
            wdToast(res.message);
        }).fail(function (xhr) {
            const msg = (xhr.responseJSON?.errors && xhr.responseJSON.errors[0])
                || (xhr.responseJSON?.errors && Object.values(xhr.responseJSON.errors).flat()[0])
                || xhr.responseJSON?.message
                || 'تعذر تأكيد الحجز، راجع البيانات والرصيد.';
            wdToast(msg, 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });
})();
</script>
@endpush
