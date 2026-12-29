<script>
(function () {
    const products = {{ Js::from($products->values()) }};
    const bloodTypes = {{ Js::from($bloodTypes) }};
    const stocks = {{ Js::from($catalog['stocks']) }};
    const tiers = {{ Js::from($catalog['tiers']) }};
    const tierOverrides = {{ Js::from($catalog['tier_price_overrides']) }};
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
        const typeMap = (tierOverrides[prodId] && tierOverrides[prodId][bType]) || {};
        const tierHtml = rowTiers.length ? rowTiers.map((t, i) => {
            const checked = prevTier ? (t.id === prevTier) : (i === 0);
            const hasOverride = Object.prototype.hasOwnProperty.call(typeMap, String(t.id)) && typeMap[String(t.id)] !== null && typeMap[String(t.id)] !== '';
            const unitP = hasOverride ? Math.max(0, Number(typeMap[String(t.id)])) : Math.max(0, Number(t.price_per_bag));
            const donorTxt = t.donors_per_bag > 0
                ? ' · ' + t.donors_per_bag + ' متبرع (' + (t.donor_scope === 'same' ? 'نفس الفصيلة' : 'أي فصيلة') + ')'
                : ' · بدون متبرعين';
            return '<label class="btn btn-sm ' + (checked ? 'btn-danger' : 'btn-outline-secondary') + ' me-1 mb-1">' +
                '<input type="radio" class="btn-check js-row-tier" name="items[' + idx + '][tier_id]" value="' + t.id + '"' +
                ' data-price="' + unitP + '" data-donors="' + t.donors_per_bag + '" data-title="' + escapeHtml(t.title) + '"' +
                (checked ? ' checked' : '') + '>' +
                escapeHtml(t.title) + ' — ' + unitP.toLocaleString('ar-EG') + ' ج' + donorTxt +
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
            const unitPrice = $tier.length ? Number($tier.data('price')) : Number(prod.base_price);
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
        $.ajax({
            url: {{ Js::from(route('site.booking.store')) }},
            method: 'POST',
            data: new FormData(this),
            processData: false,
            contentType: false
        }).done(function (res) {
            if (res.data && res.data.code) {
                wdSaveGuestCode('booking', res.data.code);
            }
            wdPlaySound('status');
            $('#confirmedCode').text(res.data.code);
            $('#confirmedTotal').text('الإجمالي المعتمد: ' + Number(res.data.total_amount).toLocaleString('ar-EG') + ' ج');
            $('#bookingForm').addClass('d-none');
            $('#bookingSuccessCard').removeClass('d-none');
            wdToast(res.message);
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'تعذر تأكيد الحجز، راجع البيانات والرصيد.'), 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });
})();
</script>
