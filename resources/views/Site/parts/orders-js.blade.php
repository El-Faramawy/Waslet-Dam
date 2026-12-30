<script>
(function () {
    const initialSummary = {{ Js::from($summary) }};
    const sessionReqCodes = {{ Js::from($sessionReqCodes) }};
    const sessionBookCodes = {{ Js::from($sessionBookCodes) }};

    // Sync session codes into localStorage so guest orders survive session expiry
    sessionReqCodes.forEach(c => wdSaveGuestCode('request', c));
    sessionBookCodes.forEach(c => wdSaveGuestCode('booking', c));

    function esc(str) {
        return $('<div>').text(String(str == null ? '' : str)).html();
    }

    function renderOrders(summary) {
        const requests = (summary && summary.requests) || [];
        const bookings = (summary && summary.bookings) || [];

        if (!requests.length) {
            $('#myRequestsGrid').html(
                '<div class="col-12"><div class="wd-panel text-center py-4 text-muted">' +
                '<i class="bi bi-broadcast fs-2 d-block mb-2 opacity-50"></i>' +
                '<div class="fw-bold mb-2">لا توجد طلبات موحّدة حالياً</div>' +
                '<a href="{{ route('site.request') }}" class="btn btn-sm btn-wd">إرسال طلب موحّد لكل البنوك</a>' +
                '</div></div>'
            );
        } else {
            $('#myRequestsGrid').html(requests.map(function (r) {
                const offersBadge = r.offers_count > 0
                    ? '<span class="badge bg-success px-2 py-1"><i class="bi bi-bell-fill ms-1"></i>' + r.offers_count + ' عرض قبول متاح</span>'
                    : '<span class="badge bg-light text-muted border px-2 py-1">بانتظار عروض البنوك</span>';
                return '<div class="col-md-6">' +
                    '<div class="wd-panel h-100 d-flex flex-column">' +
                        '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                            '<div>' +
                                '<h3 class="h6 fw-900 font-monospace text-wd mb-1">#' + esc(r.code) + '</h3>' +
                                '<div class="small text-muted">' + esc(r.city) + ' · ' + esc(r.created_at) + '</div>' +
                            '</div>' +
                            '<span class="badge ' + r.status_class + '">' + esc(r.status_label) + '</span>' +
                        '</div>' +
                        '<div class="fw-bold small mb-2">' + esc(r.items_text) + '</div>' +
                        '<div class="d-flex flex-wrap align-items-center gap-2 mb-3">' +
                            offersBadge +
                            (r.booking_code ? '<span class="badge bg-info-subtle text-info font-monospace">حجز #' + esc(r.booking_code) + '</span>' : '') +
                        '</div>' +
                        '<a href="' + esc(r.track_url) + '" class="btn btn-sm ' + (r.offers_count > 0 ? 'btn-wd' : 'btn-wd-outline') + ' mt-auto">' +
                            '<i class="bi bi-eye-fill ms-1"></i> ' + (r.offers_count > 0 ? 'مراجعة العروض واختيار الأنسب' : 'متابعة حالة الطلب') +
                        '</a>' +
                    '</div></div>';
            }).join(''));
        }

        if (!bookings.length) {
            $('#myBookingsGrid').html(
                '<div class="col-12"><div class="wd-panel text-center py-4 text-muted">' +
                '<i class="bi bi-calendar2-check fs-2 d-block mb-2 opacity-50"></i>' +
                '<div class="fw-bold mb-2">لا توجد حجوزات مسجّلة على هذا المتصفح بعد</div>' +
                '<a href="{{ route('home') }}" class="btn btn-sm btn-wd-outline">البحث عن بنك دم</a>' +
                '</div></div>'
            );
        } else {
            $('#myBookingsGrid').html(bookings.map(function (b) {
                return '<div class="col-md-6">' +
                    '<div class="wd-panel h-100 d-flex flex-column">' +
                        '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                            '<div>' +
                                '<h3 class="h6 fw-900 font-monospace text-wd mb-1">#' + esc(b.code) + '</h3>' +
                                '<div class="fw-bold small text-dark">' + esc(b.bank_name) + ' <span class="text-muted fw-normal">(' + esc(b.bank_city) + ')</span></div>' +
                            '</div>' +
                            '<span class="badge ' + b.status_class + '">' + esc(b.status_label) + '</span>' +
                        '</div>' +
                        '<div class="small mb-2">' + esc(b.items_text) + '</div>' +
                        (b.bank_address ? '<div class="small text-muted mb-2"><i class="bi bi-geo-alt-fill text-wd ms-1"></i>' + esc(b.bank_address) + (b.bank_hours ? ' · <i class="bi bi-clock ms-1"></i>' + esc(b.bank_hours) : '') + '</div>' : '') +
                        '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 rounded-3 bg-light small mb-2">' +
                            '<span>' + b.total_bags + ' وحدة · ' + (b.donors_required > 0 ? b.donors_required + ' متبرع' : 'بدون متبرعين') + '</span>' +
                            '<strong class="text-wd">' + Number(b.total_amount).toLocaleString('ar-EG') + ' ج.م</strong>' +
                        '</div>' +
                        '<div class="mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top small">' +
                            wdPhoneHtml(b.bank_phone) +
                            '<div class="d-flex align-items-center gap-2">' +
                                (b.bank_map_url ? '<a href="' + esc(b.bank_map_url) + '" target="_blank" rel="noopener" class="btn btn-sm btn-wd-light py-1 px-2 fw-bold"><i class="bi bi-map-fill text-wd ms-1"></i>الموقع</a>' : '') +
                                '<span class="text-muted">' + esc(b.created_at) + '</span>' +
                            '</div>' +
                        '</div>' +
                    '</div></div>';
            }).join(''));
        }
    }

    renderOrders(initialSummary);

    $(document).on('wd:site-orders-update', function (_evt, data) {
        renderOrders(data);
    });

    $('#lookupOrderForm').on('submit', function (event) {
        event.preventDefault();
        const $btn = $('#lookupSubmitBtn').prop('disabled', true);
        $.post({{ Js::from(route('site.my-orders.lookup')) }}, $(this).serialize())
            .done(function (res) {
                if (res.data && res.data.code) {
                    wdSaveGuestCode(res.data.type, res.data.code);
                }
                wdToast(res.message);
                window.location.reload();
            })
            .fail(function (xhr) {
                wdToast(wdFirstError(xhr, 'تعذر العثور على الكود'), 'error');
            })
            .always(function () {
                $btn.prop('disabled', false);
            });
    });
})();
</script>
