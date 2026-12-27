<script>
(function () {
    const availability = {{ Js::from($summary['availability']) }};
    const searchUrl = {{ Js::from(route('site.search-banks')) }};
    const requestUrl = {{ Js::from(url('request')) }};
    let userLat = null;
    let userLng = null;
    let hasSearched = false;
    let geoTried = false;

    function updateTypeCounts() {
        const $checkedProd = $('input[name="product"]:checked');
        const prod = $checkedProd.val();
        const unit = $checkedProd.data('unit') || 'كيس';
        const map = availability[prod] || {};
        $('.wd-type-btn').each(function () {
            const type = $(this).data('type');
            const count = Number(map[type] || 0);
            const $count = $(this).find('.js-type-count');
            $count.toggleClass('zero', count === 0);
            $count.text(count > 0 ? count.toLocaleString('ar-EG') + ' ' + unit : 'غير متوفر');
        });
    }

    function escapeHtml(text) {
        return $('<div>').text(String(text || '')).html();
    }

    function renderResults(items, prodLabel, bloodType) {
        const $grid = $('#resultsGrid');
        const $head = $('#resultsHead');
        $('#resultsSummary').html(
            '<span class="wd-pill">' + items.length + ' بنك دم متاح</span>' +
            '<span class="wd-pill bg-light text-dark">' + escapeHtml(prodLabel) + ' · <span class="ltr">' + escapeHtml(bloodType) + '</span></span>'
        );
        $head.removeClass('d-none');

        if (!items.length) {
            $grid.html(
                '<div class="col-12"><div class="wd-empty">' +
                '<div class="ic"><i class="bi bi-emoji-frown"></i></div>' +
                '<h3 class="h5 fw-800">لا توجد بنوك متاحة حالياً</h3>' +
                '<p class="text-muted mb-3">جرّب البحث في جميع المحافظات أو أرسل طلباً موحّداً لكل البنوك القريبة.</p>' +
                '<a href="' + requestUrl + '" class="btn btn-wd"><i class="bi bi-broadcast ms-1"></i> أرسل طلباً موحّداً الآن</a>' +
                '</div></div>'
            );
            return;
        }

        const html = items.map(function (bank) {
            const ratingHtml = bank.rating_count > 0
                ? '<span class="badge bg-warning-subtle text-dark"><i class="bi bi-star-fill text-warning ms-1"></i>' + bank.rating_avg + ' (' + bank.rating_count + ')</span>'
                : '';
            const distHtml = bank.distance_km !== null
                ? '<span class="badge bg-light text-dark border"><i class="bi bi-geo-alt-fill text-wd ms-1"></i>' + bank.distance_km + ' كم</span>'
                : '';
            const verifyHtml = bank.is_verified
                ? '<span class="badge bg-success-subtle text-success"><i class="bi bi-patch-check-fill ms-1"></i>موثّق</span>'
                : '';

            return '<div class="col-md-6 col-lg-4">' +
                '<div class="wd-bank-card h-100 d-flex flex-column">' +
                '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
                '<div><h3 class="h6 fw-900 mb-1">' + escapeHtml(bank.name) + '</h3>' +
                '<div class="small text-muted">' + escapeHtml(bank.city_name) + ' · ' + escapeHtml(bank.hours) + '</div></div>' +
                '<div class="text-end"><span class="badge bg-danger fs-6">' + escapeHtml(bank.blood_type) + '</span></div>' +
                '</div>' +
                '<div class="d-flex flex-wrap gap-1 mb-3">' + verifyHtml + ratingHtml + distHtml + '</div>' +
                '<div class="small text-muted mb-3"><i class="bi bi-geo-alt ms-1"></i>' + escapeHtml(bank.address) + '</div>' +
                '<div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">' +
                '<div><div class="small text-muted">المتاح</div><strong class="text-success">' + bank.quantity + ' ' + escapeHtml(bank.unit) + '</strong></div>' +
                '<div class="text-center"><div class="small text-muted">تبدأ من</div><strong class="text-wd">' + Number(bank.min_price).toLocaleString('ar-EG') + ' ج</strong></div>' +
                '<a href="' + escapeHtml(bank.booking_url) + '" class="btn btn-wd btn-sm px-3">احجز الآن</a>' +
                '</div></div></div>';
        }).join('');

        $grid.html(html);
    }

    function executeSearchRequest(shouldScroll) {
        const product = $('input[name="product"]:checked').val();
        const bloodType = $('input[name="blood_type"]:checked').val();
        const filter = $('input[name="filter"]:checked').val();
        const cityId = $('#govSelect').val();
        const sort = $('#sortSelect').val();

        if (!product || !bloodType) {
            wdToast('برجاء اختيار المشتق وفصيلة الدم أولاً', 'error');
            return;
        }

        hasSearched = true;
        $('#resultsGrid').html('<div class="col-12 text-center py-5"><div class="spinner-border text-danger"></div></div>');
        $.get(searchUrl, {
            product: product,
            blood_type: bloodType,
            filter: filter,
            city_id: filter === 'gov' ? cityId : '',
            sort: sort,
            lat: userLat,
            lng: userLng
        }).done(function (res) {
            const label = $('label[for="prod-' + product + '"] .pl').text();
            renderResults((res.data && res.data.results) || [], label, bloodType);
            if (shouldScroll) {
                document.getElementById('results').scrollIntoView({ behavior: 'smooth' });
            }
        }).fail(function (xhr) {
            wdToast(wdFirstError(xhr, 'حدث خطأ أثناء البحث، حاول مرة أخرى'), 'error');
        });
    }

    function runSearch(shouldScroll) {
        const mode = $('input[name="orderMode"]:checked').val();
        const product = $('input[name="product"]:checked').val();
        const bloodType = $('input[name="blood_type"]:checked').val();
        const filter = $('input[name="filter"]:checked').val();
        const cityId = $('#govSelect').val();

        if (mode === 'broadcast') {
            window.location.href = requestUrl + '?kind=' + encodeURIComponent(product) + '&type=' + encodeURIComponent(bloodType);
            return;
        }

        if (filter === 'gov' && !cityId) {
            $('#govSelect').addClass('is-invalid').focus();
            wdToast('برجاء اختيار المحافظة أولاً', 'error');
            return;
        }

        if (filter === 'nearest' && !geoTried && navigator.geolocation) {
            geoTried = true;
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    userLat = pos.coords.latitude;
                    userLng = pos.coords.longitude;
                    executeSearchRequest(shouldScroll);
                },
                function () {
                    executeSearchRequest(shouldScroll);
                },
                { timeout: 3500, maximumAge: 600000 }
            );
            return;
        }

        executeSearchRequest(shouldScroll);
    }

    $('input[name="product"]').on('change', function () {
        updateTypeCounts();
        if (hasSearched && $('input[name="orderMode"]:checked').val() === 'direct') {
            runSearch(false);
        }
    });
    $('input[name="blood_type"]').on('change', function () {
        if (hasSearched && $('input[name="orderMode"]:checked').val() === 'direct') {
            runSearch(false);
        }
    });
    $('input[name="orderMode"]').on('change', function () {
        const isBroadcast = $(this).val() === 'broadcast';
        $('#searchFiltersCol').toggleClass('d-none', isBroadcast);
        $('#broadcastHint').toggleClass('d-none', !isBroadcast);
        $('#typeStepNum').text(isBroadcast ? '2' : '3');
        $('#searchBtn').html(isBroadcast
            ? '<i class="bi bi-broadcast ms-1"></i> متابعة وإرسال طلب موحّد لكل البنوك'
            : '<i class="bi bi-search ms-1"></i> ابحث عن بنوك الدم المتاحة');
    });
    $('#govSelect').on('change', function () {
        $(this).removeClass('is-invalid');
        if ($(this).val()) {
            $('#fGov').prop('checked', true);
            if (hasSearched && $('input[name="orderMode"]:checked').val() === 'direct') {
                runSearch(false);
            }
        }
    });
    $('input[name="filter"]').on('change', function () {
        if ($(this).val() !== 'gov') {
            $('#govSelect').removeClass('is-invalid');
            if (hasSearched) {
                runSearch(false);
            }
        }
    });
    $('#sortSelect').on('change', function () {
        if (hasSearched) {
            runSearch(false);
        }
    });
    $('#searchForm').on('submit', function (event) {
        event.preventDefault();
        runSearch(true);
    });
})();
</script>
