<script>
(function () {
    const initialOpenIds = {{ Js::from($openRequestIds) }};
    const offerMeta = {};
    @foreach($entries as $entry)
        offerMeta[{{ (int) $entry['request']->id }}] = {{ Js::from([
            'code' => $entry['request']->code,
            'eta' => (int) ($entry['my_offer']?->eta_minutes ?? 30),
            'note' => (string) ($entry['my_offer']?->note ?? ''),
            'items' => $entry['offer_items'],
        ]) }};
    @endforeach

    function esc(str) {
        return $('<div>').text(String(str == null ? '' : str)).html();
    }

    function updateOfferPreview() {
        let minTotal = 0;
        let maxTotal = 0;
        let missingItem = false;

        $('#offerItemsContainer .js-offer-item-card').each(function () {
            const bags = Number($(this).data('bags') || 1);
            let itemMin = Infinity;
            let itemMax = -1;

            $(this).find('.js-offer-opt-row').each(function () {
                const checked = $(this).find('.js-opt-check').is(':checked');
                const price = Math.max(0, Number($(this).find('.js-opt-price').val() || 0));
                const sub = price * bags;
                $(this).toggleClass('opacity-50', !checked);
                $(this).find('.js-opt-price').prop('disabled', !checked);
                $(this).find('.js-opt-sub').text(sub.toLocaleString('ar-EG') + ' ج');

                if (checked) {
                    if (sub < itemMin) itemMin = sub;
                    if (sub > itemMax) itemMax = sub;
                }
            });

            if (itemMax < 0) {
                missingItem = true;
            } else {
                minTotal += itemMin;
                maxTotal += itemMax;
            }
        });

        if (missingItem) {
            $('#offerTotalPreview').html(
                '<span class="text-danger fw-bold"><i class="bi bi-exclamation-triangle-fill ms-1"></i> يجب تحديد خيار شراء واحد على الأقل لكل مشتق مطلوب.</span>'
            );
            return;
        }

        const rangeText = minTotal === maxTotal
            ? Number(minTotal).toLocaleString('ar-EG') + ' ج.م'
            : 'من ' + Number(minTotal).toLocaleString('ar-EG') + ' إلى ' + Number(maxTotal).toLocaleString('ar-EG') + ' ج.م';
        $('#offerTotalPreview').html(
            '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">' +
            '<span class="fw-bold text-dark"><i class="bi bi-calculator-fill text-wd ms-1"></i> الإجمالي التقديري الذي سيظهر للعميل حسب اختياره:</span>' +
            '<strong class="fs-6 text-wd">' + rangeText + '</strong></div>'
        );
    }

    function renderOfferItems(items) {
        const html = (items || []).map(function (item, itemIdx) {
            const optsHtml = (item.options || []).map(function (opt, optIdx) {
                const sub = Number(opt.price_per_bag || 0) * Number(item.bags || 1);
                return '<div class="row g-2 align-items-center p-2 rounded-3 bg-white border js-offer-opt-row"' +
                    ' data-tier-id="' + esc(opt.tier_id == null ? '' : opt.tier_id) + '"' +
                    ' data-title="' + esc(opt.title) + '"' +
                    ' data-donors="' + Number(opt.donors_per_bag || 0) + '"' +
                    ' data-scope="' + esc(opt.donor_scope || 'none') + '"' +
                    ' data-donor-label="' + esc(opt.donor_label || '') + '">' +
                    '<div class="col-12 col-md-6">' +
                        '<label class="d-flex align-items-start gap-2 mb-0 cursor-pointer">' +
                            '<input type="checkbox" class="form-check-input mt-1 js-opt-check" id="opt_' + itemIdx + '_' + optIdx + '"' + (opt.checked !== false ? ' checked' : '') + '>' +
                            '<span>' +
                                '<strong class="d-block small text-dark">' + esc(opt.title) + '</strong>' +
                                '<small class="text-muted"><i class="bi bi-people-fill text-wd ms-1"></i>' + esc(opt.donor_label || '') + '</small>' +
                            '</span>' +
                        '</label>' +
                    '</div>' +
                    '<div class="col-7 col-md-3">' +
                        '<div class="input-group input-group-sm">' +
                            '<input type="number" min="0" max="100000" class="form-control fw-bold text-center js-opt-price" value="' + Number(opt.price_per_bag || 0) + '" aria-label="سعر الكيس">' +
                            '<span class="input-group-text">ج / ' + esc(item.unit || 'كيس') + '</span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="col-5 col-md-3 text-end">' +
                        '<div class="small text-muted">× ' + item.bags + ' =</div>' +
                        '<strong class="text-wd small js-opt-sub">' + sub.toLocaleString('ar-EG') + ' ج</strong>' +
                    '</div>' +
                '</div>';
            }).join('');

            return '<div class="border rounded-4 p-3 bg-light js-offer-item-card"' +
                ' data-req-item-id="' + item.request_item_id + '"' +
                ' data-prod-id="' + item.blood_product_id + '"' +
                ' data-blood-type="' + esc(item.blood_type) + '"' +
                ' data-bags="' + item.bags + '"' +
                ' data-term="' + esc(item.term_text || '') + '">' +
                '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">' +
                    '<div class="d-flex align-items-center gap-2">' +
                        '<span class="badge bg-danger fs-6 ltr">' + esc(item.blood_type) + '</span>' +
                        '<strong class="text-dark">' + item.bags + ' × ' + esc(item.product_label) + '</strong>' +
                    '</div>' +
                    '<small class="text-muted">عدّل سعر الكيس إن أردت أو أزل تحديد أي خيار</small>' +
                '</div>' +
                '<div class="d-flex flex-column gap-2">' + optsHtml + '</div>' +
                (item.term_text ? '<div class="small text-muted mt-2"><i class="bi bi-shield-check text-wd ms-1"></i>' + esc(item.term_text) + '</div>' : '') +
            '</div>';
        }).join('');

        $('#offerItemsContainer').html(html);
        updateOfferPreview();
    }

    $('#reqFilter').on('change', function () {
        const val = $(this).val();
        $('.js-req-card').each(function () {
            $(this).toggleClass('d-none', val !== 'all' && $(this).data('state') !== val);
        });
    });

    $(document).on('click', '.js-view-req-docs', function () {
        const letter = $(this).data('letter');
        const idDoc = $(this).data('id-doc');
        $('#rdCode').text('#' + $(this).data('code'));
        $('#rdPatient').text($(this).data('patient'));
        $('#rdLetterWrap').html(letter ? '<img src="' + letter + '" class="img-fluid rounded" style="max-height:280px">' : '<div class="text-muted small py-5">لم يُرفق جواب مستشفى</div>');
        $('#rdIdWrap').html(idDoc ? '<img src="' + idDoc + '" class="img-fluid rounded" style="max-height:280px">' : '<div class="text-muted small py-5">لم تُرفق صورة بطاقة</div>');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('reqDocsModal')).show();
    });

    $(document).on('click', '.js-open-offer', function () {
        const reqId = Number($(this).data('id'));
        const meta = offerMeta[reqId];
        if (!meta) return;
        $('#offerRequestId').val(reqId);
        $('#offerCode').text('#' + meta.code);
        $('#offerEta').val(String(meta.eta || 30));
        $('#offerNote').val(meta.note || '');
        renderOfferItems(meta.items || []);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('offerModal')).show();
    });

    $(document).on('change input', '.js-opt-check, .js-opt-price', updateOfferPreview);

    $('#offerForm').on('submit', function (event) {
        event.preventDefault();
        const id = $('#offerRequestId').val();
        const itemOffers = [];
        let valid = true;

        $('#offerItemsContainer .js-offer-item-card').each(function () {
            const $card = $(this);
            const selectedOpts = [];
            $card.find('.js-offer-opt-row').each(function () {
                const $row = $(this);
                if (!$row.find('.js-opt-check').is(':checked')) return;
                const tierRaw = String($row.attr('data-tier-id') || '');
                selectedOpts.push({
                    tier_id: tierRaw !== '' ? Number(tierRaw) : null,
                    title: $row.attr('data-title') || 'خيار الشراء',
                    price_per_bag: Math.max(0, Number($row.find('.js-opt-price').val() || 0)),
                    donors_per_bag: Math.max(0, Number($row.attr('data-donors') || 0)),
                    donor_scope: $row.attr('data-scope') || 'none',
                    donor_label: $row.attr('data-donor-label') || ''
                });
            });

            if (!selectedOpts.length) {
                valid = false;
                return false;
            }

            itemOffers.push({
                request_item_id: Number($card.attr('data-req-item-id')),
                blood_product_id: Number($card.attr('data-prod-id')),
                blood_type: $card.attr('data-blood-type'),
                bags: Number($card.attr('data-bags')),
                term_text: $card.attr('data-term') || '',
                options: selectedOpts
            });
        });

        if (!valid || !itemOffers.length) {
            wdToast('يجب اختيار خيار شراء واحد على الأقل لكل مشتق في الطلب.', 'error');
            return;
        }

        const $btn = $('#offerSubmitBtn').prop('disabled', true);
        $.post("{{ url('bank/requests') }}/" + id + "/offer", {
            eta_minutes: Number($('#offerEta').val() || 30),
            note: $('#offerNote').val() || '',
            item_offers: itemOffers
        }).done(function (res) {
            wdToast(res.message);
            window.location.reload();
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'تعذر إرسال العرض'), 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    $(document).on('click', '.js-decline', function () {
        $.post("{{ url('bank/requests') }}/" + $(this).data('id') + "/decline")
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر تنفيذ الإجراء'), 'error'));
    });

    $(document).on('click', '.js-withdraw', function () {
        $.post("{{ url('bank/requests') }}/" + $(this).data('id') + "/withdraw")
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر سحب العرض'), 'error'));
    });

    // Auto-refresh requests page if a new request arrives OR another bank wins an open request
    $(document).on('wd:bank-live-update', function (_evt, data) {
        if ($('.modal.show').length) return;
        const incomingIds = Array.isArray(data.open_request_ids) ? data.open_request_ids : [];
        if (JSON.stringify(incomingIds) !== JSON.stringify(initialOpenIds)) {
            window.location.reload();
        }
    });
})();
</script>
