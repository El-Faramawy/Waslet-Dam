<script>
(function () {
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
        $('#offerRequestId').val($(this).data('id'));
        $('#offerCode').text('#' + $(this).data('code'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('offerModal')).show();
    });

    $('#offerForm').on('submit', function (event) {
        event.preventDefault();
        const id = $('#offerRequestId').val();
        $.post("{{ url('bank/requests') }}/" + id + "/offer", $(this).serialize())
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر إرسال العرض'), 'error'));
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
})();
</script>
