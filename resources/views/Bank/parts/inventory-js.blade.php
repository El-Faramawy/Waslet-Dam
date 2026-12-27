<script>
(function () {
    function saveRowStock($row) {
        const qty = Math.max(0, Number($row.find('.js-qty').val() || 0));
        $row.find('.js-qty').val(qty);
        $.post({{ Js::from(route('bank.inventory.update')) }}, {
            blood_product_id: $row.data('product'),
            blood_type: $row.data('type'),
            quantity: qty
        }).done(function (res) {
            wdToast(res.message);
            const $badge = $row.find('.js-state');
            const $bar = $row.find('.js-level-bar');
            const pct = Math.min(100, Math.round((qty / 25) * 100));
            $badge.removeClass('bg-danger bg-warning bg-success text-dark');
            $bar.removeClass('lvl-low lvl-mid lvl-high low mid high').css('width', pct + '%');
            if (qty === 0) {
                $badge.addClass('bg-danger').text('نافد');
                $bar.addClass('lvl-low');
            } else if (qty <= 5) {
                $badge.addClass('bg-warning text-dark').text('منخفض');
                $bar.addClass('lvl-mid');
            } else {
                $badge.addClass('bg-success').text('متوفر');
                $bar.addClass('lvl-high');
            }
            $row.find('.js-qty-label').text(qty + ' ' + ($row.data('unit') || 'وحدة'));
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'تعذر تحديث الرصيد'), 'error');
        });
    }

    $(document).on('click', '.js-step', function () {
        const $row = $(this).closest('.js-stock-row');
        const $input = $row.find('.js-qty');
        const nextVal = Math.max(0, Number($input.val() || 0) + Number($(this).data('delta')));
        $input.val(nextVal);
        saveRowStock($row);
    });

    $(document).on('click', '.js-save-stock', function () {
        saveRowStock($(this).closest('.js-stock-row'));
    });

    $('#batchForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.inventory.batch')) }}, $(this).serialize())
            .done(function (res) {
                wdToast(res.message);
                window.location.reload();
            })
            .fail(function (xhr) {
                wdToast(wdFirstError(xhr, 'تعذر تنفيذ الدفعة'), 'error');
            });
    });
})();
</script>
