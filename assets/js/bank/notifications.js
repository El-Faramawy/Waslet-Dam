/* =========================================================
   وصلة دم | Blood Bank Full Notifications Page Logic
   - Filter: All / Unread / Read
   - Mark single notification as read
   - Mark all notifications as read
   - Updates topbar bell badge & sidebar badge immediately
   ========================================================= */
$(function () {
  'use strict';

  var bank = window.WDBankShell ? WDBankShell.getBank() : WD.currentBank();
  if (!bank) return;

  var filter = 'all';
  var iconMap = {
    new_request: 'bi-broadcast',
    new_booking: 'bi-calendar2-plus',
    selected: 'bi-check2-circle',
    not_selected: 'bi-x-circle',
    cancelled: 'bi-x-circle',
    booking_done: 'bi-star-half',
    contact_ack: 'bi-headset'
  };

  function targetLink(n) {
    if (n.type === 'new_request') return { href: 'requests.html', label: 'الطلبات الجديدة' };
    if (n.type === 'contact_ack') return { href: 'contact.html', label: 'تواصل معنا والدعم' };
    return { href: 'bookings.html', label: 'الحجوزات الحالية' };
  }

  function render() {
    var to = 'bank:' + bank.id;
    var all = WD.getNotifs(to);
    var unreadCount = all.filter(function (n) { return !n.read; }).length;
    $('#notifPageUnreadCount').text(unreadCount);
    $('#markAllPageBtn').prop('disabled', unreadCount === 0);

    var list = all.filter(function (n) {
      if (filter === 'unread') return !n.read;
      if (filter === 'read') return !!n.read;
      return true;
    });

    if (!list.length) {
      $('#notifPageList').html(
        '<div class="text-center text-muted py-5">' +
          '<i class="bi bi-bell-slash fs-1 d-block mb-2 opacity-50"></i>' +
          '<div class="fw-bold">لا توجد إشعارات في هذا التصنيف</div>' +
        '</div>'
      );
      return;
    }

    $('#notifPageList').html(list.map(function (n) {
      var ic = iconMap[n.type] || 'bi-info-circle';
      var link = targetLink(n);
      return '<article class="wd-notif-page-item ' + (n.read ? '' : 'unread') + '" data-nid="' + WD.esc(n.id) + '">' +
        '<span class="wd-notif-page-ic ' + WD.esc(n.type || '') + '"><i class="bi ' + ic + '"></i></span>' +
        '<div class="flex-grow-1 min-w-0">' +
          '<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">' +
            '<div class="fw-800">' + WD.esc(n.title || '') + (n.read ? '' : ' <span class="badge bg-danger rounded-pill ms-1">جديد</span>') + '</div>' +
            '<small class="text-muted text-nowrap">' + WD.timeAgo(n.at) + '</small>' +
          '</div>' +
          (n.msg ? '<div class="small text-muted mb-2">' + WD.esc(n.msg) + '</div>' : '') +
          '<div class="d-flex flex-wrap align-items-center gap-2">' +
            '<a href="' + link.href + '" class="btn btn-sm btn-wd-light js-open-notif-target" data-nid="' + WD.esc(n.id) + '">' +
              '<i class="bi bi-arrow-left-circle ms-1"></i> فتح ' + WD.esc(link.label) +
            '</a>' +
            (!n.read
              ? '<button type="button" class="btn btn-sm btn-outline-secondary js-mark-one" data-nid="' + WD.esc(n.id) + '">' +
                  '<i class="bi bi-check2 ms-1"></i> تحديد كمقروء' +
                '</button>'
              : '<span class="small text-success fw-bold"><i class="bi bi-check2-all ms-1"></i> مقروء</span>') +
          '</div>' +
        '</div>' +
      '</article>';
    }).join(''));
  }

  $('#notifFilterPills').on('click', '.js-nf', function () {
    $('#notifFilterPills .js-nf').removeClass('active');
    $(this).addClass('active');
    filter = $(this).data('filter');
    render();
  });

  $('#notifPageList').on('click', '.js-mark-one', function () {
    var nid = $(this).data('nid');
    WD.markNotifRead(nid);
    if (window.WDBankShell) WDBankShell.refreshChrome();
    render();
    wdToast('تم تحديد الإشعار كمقروء', 'info');
  });

  $('#notifPageList').on('click', '.js-open-notif-target', function () {
    var nid = $(this).data('nid');
    if (nid) WD.markNotifRead(nid);
  });

  $('#markAllPageBtn').on('click', function () {
    WD.markNotifsRead('bank:' + bank.id);
    if (window.WDBankShell) WDBankShell.refreshChrome();
    render();
    wdToast('تم تحديد جميع الإشعارات كمقروءة');
  });

  if (window.WDBankShell) {
    WDBankShell.onRefresh(render);
  }
  render();
});
