<script>
(function () {
    $('#clientContactForm').on('submit', function (event) {
        event.preventDefault();
        const $btn = $('#contactSubmitBtn').prop('disabled', true);
        $.post({{ Js::from(route('site.contact.store')) }}, $(this).serialize())
            .done(function (res) {
                $('#contactTicketId').text(res.data.code || '-');
                $('#contactSuccess').removeClass('d-none');
                $('#cMessage').val('');
                wdToast(res.message || 'تم إرسال رسالتك بنجاح');
            })
            .fail(function (xhr) {
                wdToast(wdFirstError(xhr, 'برجاء مراجعة الحقول المطلوبة'), 'error');
            })
            .always(function () {
                $btn.prop('disabled', false);
            });
    });
})();
</script>
