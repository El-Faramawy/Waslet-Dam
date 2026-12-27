<script>
(function () {
    if (window.location.hash === '#coverage') {
        bootstrap.Tab.getOrCreateInstance(document.getElementById('tab-coverage-btn')).show();
    }

    $('input[name="coverage_mode"]').on('change', function () {
        const isRadius = $(this).val() === 'radius';
        $('#covGovPanel').toggleClass('d-none', isRadius);
        $('#covRadiusPanel').toggleClass('d-none', !isRadius);
    });

    $('#covRadiusRange').on('input', function () { $('#covRadiusKm').val(this.value); });
    $('#covRadiusKm').on('input', function () { $('#covRadiusRange').val(Math.min(300, Number(this.value || 5))); });
    $(document).on('click', '.js-radius-preset', function () {
        const km = $(this).data('km');
        $('#covRadiusKm, #covRadiusRange').val(km);
    });

    $('#profGpsBtn').on('click', function () {
        if (!navigator.geolocation) { wdToast('المتصفح لا يدعم GPS', 'error'); return; }
        navigator.geolocation.getCurrentPosition(function (pos) {
            $('#profLat').val(pos.coords.latitude.toFixed(6));
            $('#profLng').val(pos.coords.longitude.toFixed(6));
            wdToast('تم التقاط إحداثيات موقع المستشفى بنجاح');
        }, function () {
            wdToast('تعذر تحديد الموقع عبر GPS', 'error');
        });
    });

    $('#infoForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.profile.info')) }}, $(this).serialize())
            .done(res => wdToast(res.message))
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ البيانات'), 'error'));
    });

    $('#coverageForm').on('submit', function (event) {
        event.preventDefault();
        $.post({{ Js::from(route('bank.profile.coverage')) }}, $(this).serialize())
            .done(res => wdToast(res.message))
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ النطاق'), 'error'));
    });
})();
</script>
