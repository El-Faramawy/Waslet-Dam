<script>
(function () {
    let tierSeed = Date.now();
    $(document).on('click', '.js-add-tier', function () {
        const $wrap = $(this).closest('.js-tiers-form').find('.js-tier-rows');
        $wrap.find('.js-tier-empty').remove();
        const idx = 'n' + (tierSeed++);
        $wrap.append(
            '<div class="row g-2 align-items-center p-2 border rounded-3 bg-light js-tier-row">' +
            '<div class="col-md-3"><label class="form-label small mb-1">عنوان الخيار</label><input type="text" class="form-control form-control-sm" name="tiers[' + idx + '][title]" placeholder="عنوان الخيار" required></div>' +
            '<div class="col-6 col-md-2"><label class="form-label small mb-1">السعر / وحدة (ج)</label><input type="number" class="form-control form-control-sm" name="tiers[' + idx + '][price_per_bag]" value="0" min="0" required></div>' +
            '<div class="col-6 col-md-2"><label class="form-label small mb-1">متبرعون / وحدة</label><input type="number" class="form-control form-control-sm" name="tiers[' + idx + '][donors_per_bag]" value="0" min="0"></div>' +
            '<div class="col-6 col-md-2"><label class="form-label small mb-1">نوع المتبرع</label><select class="form-select form-select-sm" name="tiers[' + idx + '][donor_scope]">' +
            '<option value="none">بدون متبرعين</option><option value="any">أي فصيلة</option><option value="same">نفس الفصيلة</option>' +
            '</select></div>' +
            '<div class="col-4 col-md-2"><label class="form-label small mb-1">شارة</label><input type="text" class="form-control form-control-sm" name="tiers[' + idx + '][badge]" placeholder="اختياري"></div>' +
            '<div class="col-2 col-md-1 text-end pt-3"><button type="button" class="btn btn-sm btn-outline-danger js-remove-tier" title="حذف"><i class="bi bi-trash"></i></button></div>' +
            '</div>'
        );
    });

    $(document).on('click', '.js-remove-tier', function () {
        $(this).closest('.js-tier-row').remove();
    });

    $('.js-tiers-form').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.pricing.tiers')) }}, $(this).serialize())
            .done(res => wdToast(res.message))
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ الباقات'), 'error'));
    });

    $('.js-rules-form').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.pricing.rules')) }}, $(this).serialize())
            .done(res => wdToast(res.message))
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ شروط الفصائل'), 'error'));
    });

    $('#presetForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.pricing.presets')) }}, $(this).serialize())
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ القالب'), 'error'));
    });

    $(document).on('click', '.js-del-preset', function () {
        const id = $(this).data('id');
        $.ajax({ url: "{{ url('bank/pricing/presets') }}/" + id, method: 'DELETE' })
            .done(res => { wdToast(res.message); window.location.reload(); });
    });

    function refreshMatrixCell($input) {
        const raw = $.trim(String($input.val() || ''));
        const defVal = Number($input.data('default') || 0);
        const $hint = $input.closest('.js-matrix-cell').find('.js-cell-hint');
        const val = raw === '' ? defVal : Math.max(0, Number(raw));

        if (raw === '' || val === defVal) {
            $input.removeClass('border-danger text-wd');
            $hint.html('<span class="text-muted">افتراضي (' + defVal.toLocaleString('ar-EG') + ' ج)</span>');
            return;
        }

        const diff = val - defVal;
        const cls = diff > 0 ? 'text-wd' : 'text-success';
        const diffTxt = ' (' + (diff > 0 ? '+' : '') + diff.toLocaleString('ar-EG') + ' ج)';
        $input.addClass('border-danger text-wd');
        $hint.html('<span class="fw-bold ' + cls + '">مخصّص' + diffTxt + '</span>');
    }

    $(document).on('input', '.js-matrix-input', function () {
        refreshMatrixCell($(this));
    });

    $(document).on('click', '.js-clear-matrix', function () {
        $(this).closest('.js-prices-form').find('.js-matrix-input').each(function () {
            $(this).val($(this).data('default'));
            refreshMatrixCell($(this));
        });
    });

    $('.js-prices-form').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.pricing.type-prices')) }}, $(this).serialize())
            .done(res => wdToast(res.message))
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ مصفوفة الأسعار'), 'error'));
    });
})();
</script>
