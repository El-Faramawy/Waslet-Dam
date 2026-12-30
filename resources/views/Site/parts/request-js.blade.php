<script>
(function () {
    const products = {{ Js::from($products->values()) }};
    const bloodTypes = {{ Js::from($bloodTypes) }};
    const preKind = {{ Js::from($preselectKind ?? 'blood') }};
    const preType = {{ Js::from($preselectType ?? 'A+') }};
    const trackedCode = {{ Js::from($tracked?->code ?? '') }};
    const trackedStatusInitial = {{ Js::from($tracked?->status ?? '') }};
    let currentStatus = trackedStatusInitial;
    let currentOffers = {{ Js::from($trackedOffers ?? []) }};
    const selectedByOffer = {};
    let idx = 0;

    function esc(str) {
        return $('<div>').text(String(str == null ? '' : str)).html();
    }

    function buildReqRow(selectedProdCode, selectedType) {
        const i = idx++;
        const defaultProd = products.find(p => p.code === selectedProdCode) || products[0];
        const defaultType = bloodTypes.includes(selectedType) ? selectedType : 'A+';
        const prodOpts = products.map(p => '<option value="' + p.id + '"' + (defaultProd && p.id === defaultProd.id ? ' selected' : '') + '>' + esc(p.label) + '</option>').join('');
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
            if (res.data && res.data.code) {
                wdSaveGuestCode('request', res.data.code);
            }
            wdToast(res.message);
            window.location.href = res.data.redirect;
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'تعذر إرسال الطلب، تأكد من البيانات.'), 'error');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    /* ---------- Tracking Page: Live Offers & Per-Item Calculator ---------- */
    function statusBadge(st) {
        if (st === 'selected') return '<span class="badge bg-success">تم اختيار هذا العرض</span>';
        return '<span class="badge bg-primary-subtle text-primary">عرض متاح</span>';
    }

    function computeOfferTotals(offer) {
        const chosenMap = selectedByOffer[offer.id] || {};
        let grandTotal = 0;
        let totalDonors = 0;
        const breakdown = [];

        (offer.items || []).forEach(function (item) {
            const opts = item.options || [];
            const chosenIdx = Number(chosenMap[item.request_item_id] ?? 0);
            const opt = opts[chosenIdx] || opts[0] || { price_per_bag: 0, donors_per_bag: 0, title: 'عرض البنك' };
            const bags = Number(item.bags || 1);
            const sub = Number(opt.price_per_bag || 0) * bags;
            const donors = Number(opt.donors_per_bag || 0) * bags;
            grandTotal += sub;
            totalDonors += donors;
            breakdown.push({
                label: bags + ' × ' + item.product_label + ' (' + item.blood_type + ')',
                unitPrice: Number(opt.price_per_bag || 0),
                subtotal: sub,
                donors: donors
            });
        });

        return { grandTotal: grandTotal, totalDonors: totalDonors, breakdown: breakdown };
    }

    function renderOfferCard(offer) {
        if (!selectedByOffer[offer.id]) {
            selectedByOffer[offer.id] = {};
            (offer.items || []).forEach(function (it) {
                selectedByOffer[offer.id][it.request_item_id] = 0;
            });
        }

        const isSelectable = currentStatus === 'open' && offer.status === 'offered';
        const itemsHtml = (offer.items || []).map(function (item) {
            const chosenIdx = Number(selectedByOffer[offer.id][item.request_item_id] ?? 0);
            const optsHtml = (item.options || []).map(function (opt, optIdx) {
                const sub = Number(opt.price_per_bag || 0) * Number(item.bags || 1);
                const checked = optIdx === chosenIdx;
                const radioName = 'offer_' + offer.id + '_item_' + item.request_item_id;
                return '<label class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 rounded-3 border mb-1 ' + (checked ? 'border-danger bg-danger-subtle bg-opacity-25' : 'bg-white') + '" style="cursor:' + (isSelectable ? 'pointer' : 'default') + '">' +
                    '<span class="d-flex align-items-start gap-2">' +
                        '<input type="radio" class="form-check-input mt-1 js-offer-radio" name="' + radioName + '" value="' + optIdx + '"' +
                        ' data-offer-id="' + offer.id + '" data-item-id="' + item.request_item_id + '"' +
                        (checked ? ' checked' : '') + (isSelectable ? '' : ' disabled') + '>' +
                        '<span>' +
                            '<strong class="d-block small text-dark">' + esc(opt.title) + '</strong>' +
                            '<small class="text-muted"><i class="bi bi-people-fill text-wd ms-1"></i>' + esc(opt.donor_label) + '</small>' +
                        '</span>' +
                    '</span>' +
                    '<span class="text-end">' +
                        '<div class="small text-muted">' + Number(opt.price_per_bag).toLocaleString('ar-EG') + ' ج / ' + esc(item.unit || 'كيس') + '</div>' +
                        '<strong class="text-wd small">' + sub.toLocaleString('ar-EG') + ' ج</strong>' +
                    '</span>' +
                '</label>';
            }).join('');

            return '<div class="p-2 rounded-3 bg-light border mb-2">' +
                '<div class="d-flex align-items-center justify-content-between gap-2 mb-2">' +
                    '<strong class="small text-dark">' + item.bags + ' × ' + esc(item.product_label) + '</strong>' +
                    '<span class="badge bg-danger ltr">' + esc(item.blood_type) + '</span>' +
                '</div>' +
                optsHtml +
                (item.term_text ? '<div class="small text-muted mt-1"><i class="bi bi-shield-check text-wd ms-1"></i>' + esc(item.term_text) + '</div>' : '') +
            '</div>';
        }).join('');

        const calc = computeOfferTotals(offer);
        const linesHtml = calc.breakdown.map(function (b) {
            return '<div class="d-flex justify-content-between small"><span>' + esc(b.label) + '</span><strong>' + b.subtotal.toLocaleString('ar-EG') + ' ج</strong></div>';
        }).join('');

        return '<div class="col-lg-6">' +
            '<div class="wd-panel h-100 d-flex flex-column js-offer-card" data-offer-id="' + offer.id + '">' +
                '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                    '<div>' +
                        '<h4 class="h6 fw-900 mb-1">' + esc(offer.bank_name) + (offer.bank_verified ? ' <i class="bi bi-patch-check-fill text-success" title="موثّق"></i>' : '') + '</h4>' +
                        '<div class="small text-muted"><i class="bi bi-geo-alt-fill text-wd ms-1"></i>' + esc(offer.bank_city) + ' · <i class="bi bi-clock ms-1"></i>زمن التجهيز: ' + offer.eta_minutes + ' دقيقة</div>' +
                    '</div>' +
                    statusBadge(offer.status) +
                '</div>' +
                '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light border mb-3 small">' +
                    '<div class="text-muted text-truncate" style="max-width:64%" title="' + esc(offer.bank_address || '') + '">' +
                        '<i class="bi bi-pin-map-fill text-wd ms-1"></i>' + esc(offer.bank_address || offer.bank_city) +
                    '</div>' +
                    '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                        '<button type="button" class="btn btn-sm btn-wd-light py-1 px-2 fw-bold js-open-bank-info" data-offer-id="' + offer.id + '">' +
                            '<i class="bi bi-hospital-fill text-wd ms-1"></i>تفاصيل البنك' +
                        '</button>' +
                        '<a href="' + esc(offer.bank_map_url || '#') + '" target="_blank" rel="noopener" class="btn btn-sm btn-light border py-1 px-2 fw-bold text-dark" title="الموقع على خرائط جوجل">' +
                            '<i class="bi bi-map-fill text-wd ms-1"></i>الموقع' +
                        '</a>' +
                    '</div>' +
                '</div>' +
                (offer.note ? '<div class="alert alert-light border small py-2 px-3 mb-3"><i class="bi bi-chat-left-text text-wd ms-1"></i>' + esc(offer.note) + '</div>' : '') +
                '<div class="mb-2">' + itemsHtml + '</div>' +
                '<div class="p-3 rounded-4 bg-light border mt-auto mb-3 js-offer-summary">' +
                    '<div class="d-flex flex-column gap-1 mb-2">' + linesHtml + '</div>' +
                    '<hr class="my-2">' +
                    '<div class="d-flex justify-content-between align-items-center small mb-1">' +
                        '<span class="text-muted">إجمالي المتبرعين المطلوبين</span>' +
                        '<strong>' + (calc.totalDonors > 0 ? calc.totalDonors + ' متبرع' : 'بدون متبرعين') + '</strong>' +
                    '</div>' +
                    '<div class="d-flex justify-content-between align-items-center">' +
                        '<span class="fw-800">الإجمالي الكلي</span>' +
                        '<strong class="fs-5 text-wd">' + calc.grandTotal.toLocaleString('ar-EG') + ' ج.م</strong>' +
                    '</div>' +
                '</div>' +
                (isSelectable
                    ? '<button type="button" class="btn btn-wd w-100 py-2 js-select-offer" data-offer-id="' + offer.id + '"><i class="bi bi-check2-circle ms-1"></i> قبول هذا العرض وتأكيد الحجز (' + calc.grandTotal.toLocaleString('ar-EG') + ' ج.م)</button>'
                    : '') +
            '</div></div>';
    }

    function renderOffersGrid() {
        const $grid = $('#offersGrid');
        if (!$grid.length) return;
        $('#offersCount').text(currentOffers.length);

        if (!currentOffers.length) {
            $grid.html(
                '<div class="col-12"><div class="wd-panel text-center py-5">' +
                '<div class="display-5 text-muted mb-2"><i class="bi bi-hourglass-split"></i></div>' +
                '<h4 class="h6 fw-800">تم إرسال طلبك للبنوك المؤهلة</h4>' +
                '<p class="small text-muted mb-0">ستظهر عروض القبول وأسعار البنوك هنا تلقائياً فور موافقة أي بنك دم.</p>' +
                '</div></div>'
            );
            return;
        }

        $grid.html(currentOffers.map(renderOfferCard).join(''));
    }

    if ($('#offersGrid').length) {
        renderOffersGrid();

        $(document).on('click', '.js-open-bank-info', function () {
            const offerId = Number($(this).data('offer-id'));
            const offer = currentOffers.find(o => Number(o.id) === offerId);
            if (!offer) return;

            $('#biName').html(esc(offer.bank_name) + (offer.bank_verified ? ' <i class="bi bi-patch-check-fill text-warning ms-1"></i>' : ''));
            $('#biSub').text((offer.bank_kind_label || 'بنك دم') + ' · ' + (offer.bank_city || ''));

            const dial = String(offer.bank_phone || '').replace(/[^0-9+]/g, '');
            $('#biCallLink').toggleClass('d-none', !dial).attr('href', dial ? ('tel:' + dial) : '#');
            $('#biMapLink').attr('href', offer.bank_map_url || '#');

            $('#biBody').html(
                '<div class="d-flex flex-column gap-3">' +
                    '<div class="p-3 rounded-4 bg-light border">' +
                        '<div class="small text-muted fw-bold mb-1"><i class="bi bi-geo-alt-fill text-wd ms-1"></i> العنوان الكامل</div>' +
                        '<div class="fw-bold text-dark">' + esc(offer.bank_city) + ' — ' + esc(offer.bank_address || 'غير محدد') + '</div>' +
                    '</div>' +
                    '<div class="row g-2">' +
                        '<div class="col-6"><div class="p-3 rounded-4 bg-light border h-100">' +
                            '<div class="small text-muted fw-bold mb-1"><i class="bi bi-clock-fill text-wd ms-1"></i> مواعيد العمل</div>' +
                            '<div class="fw-bold text-dark small">' + esc(offer.bank_hours || '24 ساعة') + '</div>' +
                        '</div></div>' +
                        '<div class="col-6"><div class="p-3 rounded-4 bg-light border h-100">' +
                            '<div class="small text-muted fw-bold mb-1"><i class="bi bi-telephone-fill text-wd ms-1"></i> رقم التواصل</div>' +
                            '<div>' + wdPhoneHtml(offer.bank_phone, 'fw-bold text-wd text-decoration-none d-inline-flex align-items-center gap-1 small') + '</div>' +
                        '</div></div>' +
                    '</div>' +
                    (offer.bank_terms ? '<div class="p-3 rounded-4 bg-light border small"><div class="fw-bold text-dark mb-1"><i class="bi bi-shield-check text-wd ms-1"></i> الشروط العامة للبنك</div><div class="text-muted">' + esc(offer.bank_terms) + '</div></div>' : '') +
                '</div>'
            );

            bootstrap.Modal.getOrCreateInstance(document.getElementById('bankInfoModal')).show();
        });

        $(document).on('change', '.js-offer-radio', function () {
            const offerId = Number($(this).data('offer-id'));
            const itemId = Number($(this).data('item-id'));
            if (!selectedByOffer[offerId]) selectedByOffer[offerId] = {};
            selectedByOffer[offerId][itemId] = Number($(this).val());
            renderOffersGrid();
        });

        $(document).on('click', '.js-select-offer', function () {
            const offerId = Number($(this).data('offer-id'));
            const $btn = $(this).prop('disabled', true);
            $.post({{ Js::from(route('site.request.select-offer')) }}, {
                offer_id: offerId,
                selected_options: selectedByOffer[offerId] || {}
            }).done(function (res) {
                if (res.data && res.data.booking_code) {
                    wdSaveGuestCode('booking', res.data.booking_code);
                }
                wdPlaySound('status');
                wdToast(res.message);
                window.location.reload();
            }).fail(function (xhr) {
                wdToast(wdFirstError(xhr, 'تعذر قبول العرض.'), 'error');
                $btn.prop('disabled', false);
            });
        });

        if (trackedCode && currentStatus === 'open') {
            wdSaveGuestCode('request', trackedCode);
            const pollUrl = {{ Js::from(url('requests')) }} + '/' + encodeURIComponent(trackedCode) + '/offers';
            let pollBusy = false;
            let offersVer = '';
            let pollTimer = null;

            function pollOffers() {
                if (document.visibilityState !== 'visible' || currentStatus !== 'open') {
                    pollTimer = setTimeout(pollOffers, 8000);
                    return;
                }
                if (pollBusy) return;
                pollBusy = true;
                $.get(pollUrl, offersVer ? { v: offersVer } : {}).done(function (res) {
                    const data = res && res.data ? res.data : null;
                    if (!data) return;
                    if (data.v) offersVer = String(data.v);
                    if (data.changed === false) return;
                    if (data.status !== 'open') {
                        window.location.reload();
                        return;
                    }
                    const nextOffers = Array.isArray(data.offers) ? data.offers : [];
                    if (JSON.stringify(nextOffers) !== JSON.stringify(currentOffers)) {
                        if (nextOffers.length > currentOffers.length) {
                            wdPlaySound('offer');
                            wdToast('وصل عرض قبول جديد من بنك دم!', 'success');
                        }
                        currentOffers = nextOffers;
                        renderOffersGrid();
                    }
                }).always(function () {
                    pollBusy = false;
                    if (currentStatus === 'open') {
                        pollTimer = setTimeout(pollOffers, 8000);
                    }
                });
            }

            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible' && currentStatus === 'open') {
                    clearTimeout(pollTimer);
                    pollOffers();
                }
            });

            pollTimer = setTimeout(pollOffers, 8000);
        }
    }
})();
</script>
