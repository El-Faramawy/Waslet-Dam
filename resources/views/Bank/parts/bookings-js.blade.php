<script>
(function () {
    const allRows = {{ Js::from($bookingRows) }};
    const rowMap = {};
    allRows.forEach(r => { rowMap[r.id] = r; });

    function esc(s) {
        return $('<div>').text(String(s == null ? '' : s)).html();
    }

    function statusBadge(st) {
        const map = {
            pending: ['bg-warning text-dark', 'قيد الانتظار'],
            accepted: ['bg-info text-white', 'مقبول'],
            done: ['bg-success text-white', 'تم التسليم'],
            cancelled: ['bg-danger text-white', 'ملغي']
        };
        const m = map[st] || ['bg-secondary text-white', st];
        return '<span class="badge ' + m[0] + '">' + m[1] + '</span>';
    }

    const dt = WDDataTable.create({
        container: '#bookingsDT',
        searchPlaceholder: 'بحث بالكود أو اسم المريض أو الهاتف أو المشتق...',
        defaultSort: { key: 'created_ts', dir: 'desc' },
        emptyText: 'لا توجد حجوزات مطابقة',
        searchMatch: (r, q) => (r.code + ' ' + r.patient_name + ' ' + r.phone + ' ' + r.items_text).toLowerCase().indexOf(q) !== -1,
        columns: [
            {
                key: 'code', label: 'الكود والمصدر', sortable: true,
                render: r => '<div class="font-monospace fw-bold text-wd">' + esc(r.code) + '</div>' +
                    '<span class="wd-chip py-0 px-2 small">' + (r.source === 'request' ? 'طلب موحّد' : 'حجز مباشر') + '</span>'
            },
            {
                key: 'patient_name', label: 'المريض', sortable: true,
                render: r => '<div class="fw-bold">' + esc(r.patient_name) + '</div>' +
                    '<div class="small text-muted font-monospace" dir="ltr">' + esc(r.phone) + '</div>'
            },
            {
                key: 'items_text', label: 'البنود والمشتقات', sortable: false,
                render: r => '<div class="small fw-semibold">' + esc(r.items_text) + '</div>' +
                    '<small class="text-muted">' + r.total_bags + ' وحدة · ' + (r.donors_required > 0 ? r.donors_required + ' متبرع' : 'بدون متبرعين') + '</small>'
            },
            {
                key: 'total_amount', label: 'المبلغ', sortable: true, sortValue: r => r.total_amount,
                render: r => '<strong class="text-dark">' + Number(r.total_amount).toLocaleString('ar-EG') + ' ج</strong>'
            },
            { key: 'status', label: 'الحالة', sortable: true, render: r => statusBadge(r.status) },
            { key: 'created_ts', label: 'التاريخ', sortable: true, sortValue: r => r.created_ts, render: r => '<span class="small text-muted">' + esc(r.created_at) + '</span>' },
            {
                key: 'actions', label: 'إجراءات', sortable: false, className: 'no-print', tdClass: 'no-print',
                render: r => {
                    let out = '<div class="d-flex flex-wrap gap-1">';
                    if (r.letter_url || r.id_url) {
                        out += '<button type="button" class="btn btn-sm btn-light border js-open-docs" data-id="' + r.id + '" title="عرض المستندات"><i class="bi bi-file-earmark-medical"></i></button>';
                    }
                    if (r.status === 'pending') {
                        out += '<button class="btn btn-sm btn-info text-white js-status" data-id="' + r.id + '" data-status="accepted">قبول</button>';
                        out += '<button class="btn btn-sm btn-outline-danger js-status" data-id="' + r.id + '" data-status="cancelled">إلغاء</button>';
                    } else if (r.status === 'accepted') {
                        out += '<button class="btn btn-sm btn-success js-status" data-id="' + r.id + '" data-status="done">تأكيد التسليم</button>';
                        out += '<button class="btn btn-sm btn-outline-danger js-status" data-id="' + r.id + '" data-status="cancelled">إلغاء</button>';
                    } else if (r.rating_state === 'can_rate') {
                        out += '<button class="btn btn-sm btn-warning js-open-rate" data-id="' + r.id + '" data-code="' + esc(r.code) + '"><i class="bi bi-star-fill ms-1"></i>قيّم العميل</button>';
                    } else if (r.rating_state === 'locked') {
                        out += '<span class="small text-muted align-self-center"><i class="bi bi-shield-lock-fill ms-1"></i>محجوب (24 س)</span>';
                    } else if (r.rating_state === 'revealed') {
                        out += '<span class="small text-success fw-bold align-self-center">تقييم العميل: ' + r.peer_score + '/5 ★</span>';
                    }
                    return out + '</div>';
                }
            }
        ]
    });

    function applyFilters() {
        const src = $('#bookSourceFilter').val();
        const st = $('#bookFilter').val();
        dt.setData(allRows.filter(r =>
            (src === 'all' || r.source === src) && (st === 'all' || r.status === st)
        ));
    }

    $('#bookSourceFilter, #bookFilter').on('change', applyFilters);
    applyFilters();

    $(document).on('click', '.js-open-docs', function () {
        const r = rowMap[$(this).data('id')];
        if (!r) return;
        $('#docsModalTitle').text('مستندات الحجز #' + r.code);
        $('#docsModalSub').text(r.patient_name + ' · ' + r.phone);
        $('#previewLetterWrap').html(r.letter_url
            ? '<img src="' + r.letter_url + '" class="img-fluid rounded" style="max-height:260px"><div class="small text-muted mt-1">' + esc(r.letter_name) + '</div>'
            : '<div class="text-muted small py-5">لا يوجد جواب مستشفى مرفق</div>');
        $('#previewIdWrap').html(r.id_url
            ? '<img src="' + r.id_url + '" class="img-fluid rounded" style="max-height:260px"><div class="small text-muted mt-1">' + esc(r.id_name) + '</div>'
            : '<div class="text-muted small py-5">لا توجد صورة بطاقة مرفقة</div>');
        $('#docsModalOrderInfo').html('<strong>البنود:</strong> ' + esc(r.items_text) + ' · <strong>المستشفى:</strong> ' + esc(r.hospital) + ' · <strong>الإجمالي:</strong> ' + Number(r.total_amount).toLocaleString('ar-EG') + ' ج.م');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('docsModal')).show();
    });

    $(document).on('click', '.js-status', function () {
        const id = $(this).data('id');
        const status = $(this).data('status');
        $.post("{{ url('bank/bookings') }}/" + id + "/status", { status: status })
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر تحديث الحالة'), 'error'));
    });

    $(document).on('click', '#bankStarPicker .wd-star-btn', function () {
        const val = Number($(this).data('val'));
        $('#ratingScoreVal').val(val);
        $('#bankStarPicker .wd-star-btn').each(function () {
            $(this).toggleClass('active', Number($(this).data('val')) <= val);
        });
    });

    $(document).on('click', '.js-open-rate', function () {
        $('#rateBookingId').val($(this).data('id'));
        $('#rateCode').text('#' + $(this).data('code'));
        $('#ratingScoreVal').val(5);
        $('#bankStarPicker .wd-star-btn').addClass('active');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('ratePatientModal')).show();
    });

    $('#rateForm').on('submit', function (event) {
        event.preventDefault();
        $.post("{{ url('bank/bookings') }}/" + $('#rateBookingId').val() + "/rate", $(this).serialize())
            .done(res => { wdToast(res.message); window.location.reload(); })
            .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ التقييم'), 'error'));
    });
})();
</script>
