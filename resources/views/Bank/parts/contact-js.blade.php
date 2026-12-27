<script>
(function () {
    $('#ticketForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.contact.store')) }}, $(this).serialize())
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر إرسال التذكرة'), 'error'));
    });
})();
</script>
