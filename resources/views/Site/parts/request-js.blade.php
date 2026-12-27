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
