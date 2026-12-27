<script>
(function () {
    $('input[name="authTab"]').on('change', function () {
        const isReg = $(this).val() === 'register';
        $('#pLoginWrap').toggleClass('d-none', isReg);
        $('#pRegisterWrap').toggleClass('d-none', !isReg);
    });

    $('#pLoginForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('site.login')) }}, $(this).serialize())
            .done(function (res) { window.location.href = res.data.redirect; })
            .fail(function (xhr) {
                $('#pLoginError').text(wdFirstError(xhr, 'فشل تسجيل الدخول')).removeClass('d-none');
            });
    });

    $('#pRegisterForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('site.register')) }}, $(this).serialize())
            .done(function (res) { window.location.href = res.data.redirect; })
            .fail(function (xhr) {
                $('#pRegError').text(wdFirstError(xhr, 'برجاء مراجعة البيانات')).removeClass('d-none');
            });
    });

    $('#pProfileForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('site.account.update')) }}, $(this).serialize())
            .done(function (res) { wdToast(res.message); })
            .fail(function (xhr) { wdToast(wdFirstError(xhr, 'تعذر حفظ التغييرات، تأكد من البيانات'), 'error'); });
    });

    $('.js-doc-upload').on('change', function () {
        const file = this.files[0];
        if (!file) return;
        const slot = $(this).data('slot');
        const data = new FormData();
        data.append('slot', slot);
        data.append('file', file);
        $.ajax({
            url: {{ Js::from(route('site.documents.store')) }},
            method: 'POST',
            data: data,
            processData: false,
            contentType: false
        }).done(function (res) {
            wdToast(res.message);
            $('#doc-preview-' + slot).html(
                '<img src="' + res.data.document.url + '" class="img-thumbnail mb-2" style="max-height:160px">' +
                '<div class="small text-success"><i class="bi bi-check-circle-fill"></i> ' + $('<div>').text(res.data.document.name).html() +
                ' (مستخدم ' + res.data.document.uses_count + ' مرة)</div>'
            );
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'فشل رفع الصورة (الحد الأقصى 4MB)'), 'error');
        });
    });

    $(document).on('click', '.js-doc-remove', function () {
        const slot = $(this).data('slot');
        $.ajax({
            url: "{{ url('account/documents') }}/" + slot,
            method: 'DELETE'
        }).done(function (res) {
            wdToast(res.message);
            $('#doc-preview-' + slot).html('<span class="text-muted">تمت الإزالة.</span>');
        });
    });

    $(document).on('click', '.js-open-rate', function () {
        $('#rateBookingId').val($(this).data('booking-id'));
        $('#rateCodeLabel').text('#' + $(this).data('code'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('rateBankModal')).show();
    });

    $('#rateBankForm').on('submit', function (event) {
        event.preventDefault();
        const id = $('#rateBookingId').val();
        $.post("{{ url('bookings') }}/" + id + "/rate", $(this).serialize())
            .done(function (res) {
                wdToast(res.message);
                window.location.reload();
            })
            .fail(function (xhr) {
                wdToast(wdFirstError(xhr, 'تعذر حفظ التقييم.'), 'error');
            });
    });
})();
</script>
