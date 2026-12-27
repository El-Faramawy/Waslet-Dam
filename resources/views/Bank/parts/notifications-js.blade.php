<script>
(function () {
    const notifItems = {{ Js::from($notifItems) }};
    const itemMap = {};
    notifItems.forEach(item => { itemMap[item.id] = item; });

    function esc(s) {
        return $('<div>').text(String(s == null ? '' : s)).html();
    }

    function renderDetailHtml(detail) {
        const rowsHtml = (detail.items || []).map(it =>
            '<tr>' +
            '<td class="fw-bold">' + esc(it.product) + '</td>' +
            '<td><span class="badge bg-danger ltr">' + esc(it.blood_type) + '</span></td>' +
            '<td><strong>' + it.bags + '</strong></td>' +
            '<td class="small text-muted">' + esc(it.tier_title) + '</td>' +
            '<td class="fw-bold">' + (it.subtotal > 0 ? Number(it.subtotal).toLocaleString('ar-EG') + ' ج' : '—') + '</td>' +
            '</tr>'
        ).join('');

        let docsHtml = '';
        if (detail.letter_url || detail.id_url) {
            docsHtml = '<div class="row g-3 mt-1">' +
                '<div class="col-md-6"><div class="small fw-800 mb-1"><i class="bi bi-file-earmark-medical-fill text-wd ms-1"></i> جواب المستشفى</div>' +
                '<div class="wd-doc-frame text-center p-2">' + (detail.letter_url
                    ? '<a href="' + detail.letter_url + '" target="_blank" rel="noopener"><img src="' + detail.letter_url + '" class="img-fluid rounded" style="max-height:190px"></a>'
                    : '<span class="small text-muted">غير مرفق</span>') + '</div></div>' +
                '<div class="col-md-6"><div class="small fw-800 mb-1"><i class="bi bi-person-vcard-fill text-wd ms-1"></i> البطاقة الشخصية</div>' +
                '<div class="wd-doc-frame text-center p-2">' + (detail.id_url
                    ? '<a href="' + detail.id_url + '" target="_blank" rel="noopener"><img src="' + detail.id_url + '" class="img-fluid rounded" style="max-height:190px"></a>'
                    : '<span class="small text-muted">غير مرفق</span>') + '</div></div>' +
                '</div>';
        }

        const phoneHtml = detail.kind === 'booking'
            ? '<a href="tel:' + esc(detail.phone) + '" class="fw-bold text-wd text-decoration-none font-monospace" dir="ltr">' + esc(detail.phone) + '</a>'
            : '<span class="font-monospace text-muted" dir="ltr">' + esc(detail.phone) + '</span>';

        return '<div class="d-flex flex-wrap align-items-center gap-2 mb-3">' +
            '<span class="badge ' + detail.status_class + ' px-3 py-2">' + esc(detail.status_label) + '</span>' +
            '<span class="wd-chip py-1 px-2 small">' + esc(detail.source_label) + '</span>' +
            '<span class="small text-muted ms-auto"><i class="bi bi-clock ms-1"></i>' + esc(detail.created_at) + '</span>' +
            '</div>' +
            '<div class="row g-2 mb-3">' +
            '<div class="col-6 col-md-3"><div class="wd-fin-mini"><small>اسم المريض</small><b class="fs-6">' + esc(detail.patient_name) + '</b></div></div>' +
            '<div class="col-6 col-md-3"><div class="wd-fin-mini"><small>رقم الهاتف</small><b class="fs-6">' + phoneHtml + '</b></div></div>' +
            '<div class="col-6 col-md-3"><div class="wd-fin-mini"><small>المستشفى</small><b class="fs-6">' + esc(detail.hospital) + '</b></div></div>' +
            '<div class="col-6 col-md-3"><div class="wd-fin-mini"><small>المحافظة</small><b class="fs-6">' + esc(detail.city) + '</b></div></div>' +
            '</div>' +
            '<div class="table-responsive mb-3">' +
            '<table class="table table-wd table-sm align-middle mb-0">' +
            '<thead><tr><th>المشتق</th><th>الفصيلة</th><th>العدد</th><th>خيار الشراء</th><th>الإجمالي</th></tr></thead>' +
            '<tbody>' + rowsHtml + '</tbody>' +
            '</table></div>' +
            '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded-4 bg-light mb-2">' +
            '<div class="small"><strong>إجمالي الوحدات:</strong> ' + detail.total_bags + ' · <strong>المتبرعون:</strong> ' + (detail.donors_required > 0 ? detail.donors_required + ' متبرع' : 'بدون متبرعين') + '</div>' +
            (detail.total_amount > 0 ? '<div class="fw-900 fs-5 text-wd">' + Number(detail.total_amount).toLocaleString('ar-EG') + ' ج.م</div>' : '') +
            '</div>' +
            (detail.notes ? '<div class="alert alert-light border small mb-2"><strong>ملاحظات:</strong> ' + esc(detail.notes) + '</div>' : '') +
            docsHtml;
    }

    $(document).on('click', '.js-open-notif-detail', function () {
        const item = itemMap[$(this).data('id')];
        if (!item || !item.detail) return;
        const detail = item.detail;
        $('#ndTitle').html('<i class="bi bi-receipt-cutoff ms-1"></i> ' + esc(detail.kind_label) + ' <span class="font-monospace">#' + esc(detail.code) + '</span>');
        $('#ndSub').text(item.title);
        $('#ndBody').html(renderDetailHtml(detail));
        $('#ndManageLink').attr('href', detail.manage_url).find('span').text(detail.manage_label);
        $('#ndMarkReadBtn').toggleClass('d-none', !item.is_unread).data('id', item.id);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('notifDetailModal')).show();
    });

    $(document).on('click', '.js-mark-read, #ndMarkReadBtn', function () {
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
