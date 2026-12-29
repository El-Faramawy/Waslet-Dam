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

    function refreshPriceRow($input) {
        const refMin = Number($input.closest('.js-prices-form').data('ref-min') || 0);
        const val = Math.max(0, Number($input.val() || 0));
        const diff = Math.max(0, val - refMin);
        const $cell = $input.closest('.js-price-row').find('.js-diff');
        $cell.html(diff > 0
            ? '<span class="badge bg-danger-subtle text-danger px-2 py-1">+' + diff.toLocaleString('ar-EG') + ' ج.م فوق الخيارات</span>'
            : '<span class="text-muted">السعر الأساسي (0 زيادة)</span>');
    }

    $(document).on('input', '.js-price-input', function () {
        refreshPriceRow($(this));
    });

    $(document).on('click', '.js-reset-all-prices', function () {
        const $form = $(this).closest('.js-prices-form');
        const refMin = Number($form.data('ref-min') || 0);
        $form.find('.js-price-input').each(function () {
            $(this).val(refMin);
            refreshPriceRow($(this));
        });
    });

    $('.js-prices-form').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.pricing.type-prices')) }}, $(this).serialize())
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ الأسعار'), 'error'));
    });
})();
</script>
