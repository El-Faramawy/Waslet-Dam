<script>
(function () {
    const liveUrl = {{ Js::from(route('bank.live-status')) }};
    let lastNotifId = {{ (int) ($bankRecentNotifs->first()['id'] ?? 0) }};
    let lastIncoming = {{ (int) ($bankIncomingCount ?? 0) }};
    let lastActiveBookings = {{ (int) ($bankPendingCount ?? 0) }};
    let inFlight = false;

    function esc(str) {
        return $('<div>').text(String(str == null ? '' : str)).html();
    }

    function setBadge($el, count) {
        if (!$el.length) return;
        const val = Math.max(0, Number(count || 0));
        $el.text(val).toggleClass('d-none', val <= 0);
    }

    function renderNotifDropdown(list) {
        const $list = $('#topNotifList');
        if (!$list.length) return;
        if (!Array.isArray(list) || !list.length) {
            $list.html(
                '<div class="text-center text-muted small py-4">' +
                '<i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>لا توجد إشعارات حالياً</div>'
            );
            return;
        }
        $list.html(list.map(function (n) {
            return '<a href="' + esc(n.route) + '" class="wd-notif-item ' + (n.is_unread ? 'unread' : '') + '">' +
                '<span class="ic ' + esc(n.type) + '"><i class="bi ' + esc(n.icon) + '"></i></span>' +
                '<div class="flex-grow-1 min-w-0">' +
                    '<b>' + esc(n.title) + '</b>' +
                    '<div class="small text-muted text-truncate">' + esc(n.message) + '</div>' +
                    '<small>' + esc(n.time_ago) + '</small>' +
                '</div></a>';
        }).join(''));
    }

    function pollBankLiveStatus() {
        if (document.visibilityState !== 'visible' || inFlight) return;
        inFlight = true;
        $.get(liveUrl).done(function (res) {
            const data = res && res.data ? res.data : null;
            if (!data) return;

            const incoming = Number(data.incoming_count || 0);
            const activeBookings = Number(data.active_bookings_count || 0);
            const unread = Number(data.unread_notifications_count || 0);

            setBadge($('#sideRequestsBadge'), incoming);
            setBadge($('#sideBookingsBadge'), activeBookings);
            setBadge($('#sideNotifBadge'), unread);
            setBadge($('#topNotifBadge'), unread);
            setBadge($('#mobileMenuBadge'), incoming + activeBookings);
            setBadge($('#mobileSectionBadge'), incoming + activeBookings);
            $('#topMarkAllBtn').toggleClass('d-none', unread <= 0);
            renderNotifDropdown(data.recent_notifications || []);

            const latestId = Number(data.latest_notification_id || 0);
            if (latestId > lastNotifId && data.latest_notification) {
                const n = data.latest_notification;
                const toastType = n.type === 'offer_accepted' ? 'success' : 'info';
                wdToast(n.title + ' — ' + n.message, toastType);
            } else if (incoming > lastIncoming) {
                wdToast('وصل طلب دم موحّد جديد يطابق رصيدك ونطاقك!', 'info');
            }

            lastNotifId = Math.max(lastNotifId, latestId);
            lastIncoming = incoming;
            lastActiveBookings = activeBookings;

            $(document).trigger('wd:bank-live-update', [data]);
        }).always(function () {
            inFlight = false;
        });
    }

    setInterval(pollBankLiveStatus, 6000);
})();
</script>
