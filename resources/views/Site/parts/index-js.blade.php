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

    function levelInfo(qty) {
        if (qty <= 5) return { bar: 'lvl-low', txt: 'txt-low', label: 'منخفض' };
        if (qty <= 12) return { bar: 'lvl-mid', txt: 'txt-mid', label: 'متوسط' };
        return { bar: 'lvl-high', txt: 'txt-high', label: 'متوفر' };
    }

    function renderResults(items, prodLabel, bloodType) {
        const $grid = $('#resultsGrid');
        const $head = $('#resultsHead');
        const totalBags = items.reduce((sum, b) => sum + Number(b.quantity || 0), 0);
        const sortBy = $('#sortSelect').val();
        const filterMode = $('input[name="filter"]:checked').val();
        const unitLabel = items.length ? items[0].unit : ($('input[name="product"]:checked').data('unit') || 'كيس');

        $('#resultsSummary').html(
            '<span class="fw-800">' + items.length + ' نتيجة</span>' +
            '<span class="wd-chip red"><i class="bi bi-droplet-fill"></i> ' + escapeHtml(prodLabel) + ' · <span class="ltr">' + escapeHtml(bloodType) + '</span></span>' +
            '<span class="wd-chip"><i class="bi bi-box-seam"></i> ' + totalBags.toLocaleString('ar-EG') + ' ' + escapeHtml(unitLabel) + ' متاح</span>'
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

        const html = items.map(function (bank, index) {
            const lvl = levelInfo(Number(bank.quantity || 0));
            const pct = Math.min(100, Math.round((Number(bank.quantity || 0) / 20) * 100));
            const icon = bank.kind === 'center' ? 'bi-droplet-half' : (bank.kind === 'bank' ? 'bi-bank2' : 'bi-hospital');
            const isNearest = sortBy === 'distance' && index === 0 && filterMode !== 'all';
            const tiersList = Array.isArray(bank.tiers) && bank.tiers.length
                ? bank.tiers
                : [{ price: bank.min_price, donors_per_bag: 0, donor_scope: 'none', donor_label: 'السعر الأساسي' }];

            const priceRowsHtml = tiersList.map(function (t) {
                const dIcon = (t.donors_per_bag <= 0 || t.donor_scope === 'none')
                    ? 'bi-check2-circle'
                    : (t.donor_scope === 'same' ? 'bi-droplet-half' : 'bi-people-fill');
                return '<div class="wd-price-row">' +
                    '<b class="wd-pr-price">' + Number(t.price).toLocaleString('ar-EG') + ' ج.م</b>' +
                    '<span class="wd-pr-sep">-</span>' +
                    '<span class="wd-pr-donor"><i class="bi ' + dIcon + '"></i> ' + escapeHtml(t.donor_label) + '</span>' +
                '</div>';
            }).join('');

            const termHtml = bank.term_text
                ? '<div class="wd-card-term" title="' + escapeHtml(bank.term_text) + '"><i class="bi bi-shield-check text-wd"></i><span class="text-truncate">' + escapeHtml(bank.term_text) + '</span></div>'
                : '';

            const ratingChip = bank.rating_count > 0
                ? '<span class="wd-badge-kind"><i class="bi bi-star-fill text-warning"></i> ' + bank.rating_avg + ' (' + bank.rating_count + ')</span>'
                : '';
            const distMeta = bank.distance_km !== null
                ? '<span><i class="bi bi-signpost-2-fill"></i> ' + bank.distance_km + ' كم</span>'
                : '';
            const dialPhone = String(bank.phone || '').replace(/[^0-9+]/g, '');
            const mapHref = (bank.lat && bank.lng)
                ? 'https://www.google.com/maps?q=' + bank.lat + ',' + bank.lng
                : 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(bank.name + ' ' + bank.city_name);

            return '<div class="col-md-6 col-xl-4"><article class="wd-bank-card h-100" style="animation-delay:' + (index * 50) + 'ms">' +
                '<div class="top">' +
                    '<div class="avatar"><i class="bi ' + icon + '"></i></div>' +
                    '<div class="flex-grow-1 min-w-0">' +
                        '<div class="d-flex flex-wrap gap-1 mb-1">' +
                            '<span class="wd-badge-kind">' + escapeHtml(bank.kind_label) + '</span>' +
                            (isNearest ? '<span class="wd-badge-kind text-wd bg-wd-soft border-0"><i class="bi bi-lightning-charge-fill"></i> الأقرب إليك</span>' : '') +
                            ratingChip +
                        '</div>' +
                        '<h3>' + escapeHtml(bank.name) + (bank.is_verified ? ' <i class="bi bi-patch-check-fill wd-verified" title="موثّق"></i>' : '') + '</h3>' +
                        '<div class="meta">' +
                            '<span><i class="bi bi-geo-alt-fill"></i> ' + escapeHtml(bank.city_name) + '</span>' +
                            distMeta +
                            '<span><i class="bi bi-clock-fill"></i> ' + escapeHtml(bank.hours) + '</span>' +
                            '<span><i class="bi bi-bullseye"></i> ' + escapeHtml(bank.coverage_label) + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="wd-stock-box">' +
                    '<div class="type-badge">' + escapeHtml(bank.blood_type) + '</div>' +
                    '<div class="flex-grow-1">' +
                        '<div class="d-flex justify-content-between align-items-end">' +
                            '<div class="qty">' + Number(bank.quantity).toLocaleString('ar-EG') + ' <small>' + escapeHtml(bank.unit + ' ' + bank.product_short) + '</small></div>' +
                            '<small class="fw-bold ' + lvl.txt + '">' + lvl.label + '</small>' +
                        '</div>' +
                        '<div class="wd-level"><span class="' + lvl.bar + '" style="width:' + pct + '%"></span></div>' +
                    '</div>' +
                '</div>' +
                '<div class="wd-card-pricing">' +
                    '<div class="wd-pricing-head"><span><i class="bi bi-cash-coin text-wd ms-1"></i> سعر ال' + escapeHtml(bank.unit) + ' وشروط المتبرعين</span></div>' +
                    '<div class="wd-price-rows">' + priceRowsHtml + '</div>' +
                    termHtml +
                '</div>' +
                '<div class="wd-updated"><i class="bi bi-arrow-repeat"></i> آخر تحديث للرصيد ' + escapeHtml(bank.updated_ago) + '</div>' +
                '<div class="foot mt-auto">' +
                    '<a href="' + escapeHtml(bank.booking_url) + '" class="btn btn-wd"><i class="bi bi-calendar2-plus ms-1"></i> احجز الآن</a>' +
                    (dialPhone ? '<a class="btn btn-wd-light wd-icon-btn" href="tel:' + escapeHtml(dialPhone) + '" title="اتصال" aria-label="اتصال"><i class="bi bi-telephone-fill"></i></a>' : '') +
                    (bank.phone ? '<button type="button" class="btn btn-wd-light wd-icon-btn js-copy-phone" data-copy="' + escapeHtml(bank.phone) + '" title="نسخ رقم البنك" aria-label="نسخ رقم البنك"><i class="bi bi-copy"></i></button>' : '') +
                    '<a class="btn btn-wd-light wd-icon-btn" target="_blank" rel="noopener" href="' + escapeHtml(mapHref) + '" title="الموقع على الخريطة" aria-label="الخريطة"><i class="bi bi-map-fill"></i></a>' +
                '</div>' +
            '</article></div>';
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
