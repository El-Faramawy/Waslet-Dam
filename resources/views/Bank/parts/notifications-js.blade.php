<script>
(function () {
    $(document).on('click', '.js-mark-read', function () {
        const id = $(this).data('id');
        $.post("{{ url('bank/notifications') }}/" + id + "/read")
            .done(res => { wdToast(res.message); window.location.reload(); });
    });

    $('#markAllBtn').on('click', function () {
        $.post({{ Js::from(route('bank.notifications.read-all')) }})
            .done(res => { wdToast(res.message); window.location.reload(); });
    });
})();
</script>
