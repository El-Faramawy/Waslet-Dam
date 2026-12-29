<script>
(function () {
    const liveOrdersUrl = {{ Js::from(route('site.my-orders.live')) }};
    const ordersPageUrl = {{ Js::from(route('site.my-orders')) }};
    const isLoggedIn = {{ patient()->check() ? 'true' : 'false' }};
    const sessionReqCodes = {{ Js::from((array) session('guest_request_codes', [])) }};
    const sessionBookCodes = {{ Js::from((array) session('guest_booking_codes', [])) }};

    sessionReqCodes.forEach(c => wdSaveGuestCode('request', c));
    sessionBookCodes.forEach(c => wdSaveGuestCode('booking', c));

    let lastVersion = '';
    let initialized = false;
    let prevReqMap = {};
    let prevBookMap = {};
    let lastInteraction = Date.now();
    let inFlight = false;
    let timerId = null;

    $(document).on('mousemove keydown click touchstart', function () {
        lastInteraction = Date.now();
    });

    function getTrackedCodes() {
        return {
            reqs: wdGetGuestCodes('request'),
            books: wdGetGuestCodes('booking')
        };
    }

    function shouldPoll() {
        if (isLoggedIn) return true;
        const codes = getTrackedCodes();
        return codes.reqs.length > 0 || codes.books.length > 0;
    }

    function updateNavBadge(activeCount, offersTotal) {
        const $badge = $('#navMyOrdersBadge');
        if (!$badge.length) return;
        const num = offersTotal > 0 ? offersTotal : activeCount;
        $badge.text(num).toggleClass('d-none', num <= 0);
    }

    function detectChangesAndNotify(data) {
        const requests = Array.isArray(data.requests) ? data.requests : [];
        const bookings = Array.isArray(data.bookings) ? data.bookings : [];

        if (initialized) {
            requests.forEach(function (r) {
                const prev = prevReqMap[r.code];
                if (prev && Number(r.offers_count || 0) > Number(prev.offers_count || 0)) {
                    wdPlaySound('offer');
                    wdToast('وصل عرض قبول جديد من بنك دم على طلبك #' + r.code + ' — اضغط للمراجعة', 'success', r.track_url);
                }
            });

            bookings.forEach(function (b) {
                const prev = prevBookMap[b.code];
                if (prev && prev.status !== b.status) {
                    const isCancel = b.status === 'cancelled';
                    wdPlaySound(isCancel ? 'urgent' : 'status');
                    wdToast(
                        'تحديث على حجزك #' + b.code + ': ' + b.status_label,
                        isCancel ? 'warning' : 'success',
                        ordersPageUrl
                    );
                }
            });
        }

        prevReqMap = {};
        requests.forEach(r => { prevReqMap[r.code] = r; });
        prevBookMap = {};
        bookings.forEach(b => { prevBookMap[b.code] = b; });
        initialized = true;
    }

    function nextDelayMs() {
        return (Date.now() - lastInteraction) > 120000 ? 25000 : 12000;
    }

    function scheduleNext() {
        clearTimeout(timerId);
        if (!shouldPoll()) return;
        timerId = setTimeout(pollSiteOrders, nextDelayMs());
    }

    function pollSiteOrders() {
        if (!shouldPoll()) return;
        if (document.visibilityState !== 'visible') {
            scheduleNext();
            return;
        }
        if (inFlight) return;
        inFlight = true;

        const codes = getTrackedCodes();
        const params = {};
        if (lastVersion) params.v = lastVersion;
        if (codes.reqs.length) params.req_codes = codes.reqs.join(',');
        if (codes.books.length) params.book_codes = codes.books.join(',');

        $.get(liveOrdersUrl, params).done(function (res) {
            const data = res && res.data ? res.data : null;
            if (!data) return;
            if (data.v) lastVersion = String(data.v);
            if (data.changed === false) return;

            updateNavBadge(Number(data.active_count || 0), Number(data.offers_total || 0));
            detectChangesAndNotify(data);
            $(document).trigger('wd:site-orders-update', [data]);
        }).always(function () {
            inFlight = false;
            scheduleNext();
        });
    }

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible' && shouldPoll()) {
            pollSiteOrders();
        }
    });

    if (shouldPoll()) {
        pollSiteOrders();
    }
})();
</script>
