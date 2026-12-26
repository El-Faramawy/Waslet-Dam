/* =========================================================
   وصلة دم | Shared Blood Bank Portal Shell (shell.js)
   Maps cleanly to layouts/bank.blade.php in Laravel!
   - Auth guard (redirects to login.html if signed out)
   - Multi-page RTL sidebar with active link highlight, live badges,
     and pinned Logout button at the bottom
   - Sticky topbar (title, bank info, globe preview, notifications,
     account dropdown -> profile.html)
   - Official hospital print letterhead
   - Cross-tab localStorage live sync with per-page refresh hook
   ========================================================= */
(function (window, $) {
  'use strict';

  var bank = WD.currentBank();
  if (!bank) {
    location.replace('login.html');
    return;
  }

  var NAV_ITEMS = [
    { group: 'المتابعة والعمليات' },
    { id: 'overview',  href: 'dashboard.html', icon: 'bi-speedometer2',               label: 'الرئيسية والإحصائيات' },
    { id: 'inventory', href: 'inventory.html', icon: 'bi-box-seam-fill',              label: 'إدارة الرصيد' },
    { id: 'requests',  href: 'requests.html',  icon: 'bi-broadcast',                  label: 'الطلبات الجديدة', badgeId: 'sideReqBadge' },
    { id: 'bookings',  href: 'bookings.html',  icon: 'bi-calendar2-week-fill',        label: 'الحجوزات والطلبات الحالية', badgeId: 'sideBookBadge' },
    { group: 'السجلات والتسعير' },
    { id: 'patients',  href: 'patients.html',  icon: 'bi-people-fill',                label: 'العملاء المسجلون' },
    { id: 'reports',   href: 'reports.html',   icon: 'bi-file-earmark-bar-graph-fill',label: 'التقارير المفصلة' },
    { id: 'pricing',   href: 'pricing.html',   icon: 'bi-tags-fill',                  label: 'الأسعار وشروط المتبرعين' },
    { group: 'الدعم والمساعدة' },
    { id: 'notifications', href: 'notifications.html', icon: 'bi-bell-fill',          label: 'الإشعارات', badgeId: 'sideNotifBadge' },
    { id: 'contact',       href: 'contact.html',       icon: 'bi-headset',            label: 'تواصل معنا والدعم' }
  ];

  var PAGE_META = {
    overview:      { title: 'الرئيسية والإحصائيات',       icon: 'bi-speedometer2' },
    inventory:     { title: 'إدارة الرصيد',               icon: 'bi-box-seam-fill' },
    requests:      { title: 'الطلبات الجديدة',            icon: 'bi-broadcast' },
    bookings:      { title: 'الحجوزات والطلبات الحالية',   icon: 'bi-calendar2-week-fill' },
    patients:      { title: 'العملاء المسجلون',           icon: 'bi-people-fill' },
    reports:       { title: 'التقارير المفصلة',           icon: 'bi-file-earmark-bar-graph-fill' },
    pricing:       { title: 'الأسعار وشروط المتبرعين',    icon: 'bi-tags-fill' },
    profile:       { title: 'بيانات البنك ونطاق الخدمة',   icon: 'bi-hospital-fill' },
    notifications: { title: 'جميع الإشعارات',             icon: 'bi-bell-fill' },
    contact:       { title: 'تواصل معنا والدعم',          icon: 'bi-headset' }
  };

  var pageId = document.body.getAttribute('data-page') || 'overview';
  var meta = PAGE_META[pageId] || PAGE_META.overview;
  var refreshCallbacks = [];
  var seenNotifIds = {};

  function snapshotNotifs() {
    WD.getNotifs('bank:' + bank.id).forEach(function (n) { seenNotifIds[n.id] = true; });
  }

  function refreshBank() {
    bank = WD.getBank(bank.id) || bank;
    return bank;
  }

  function buildSidebarHtml() {
    var navHtml = NAV_ITEMS.map(function (it) {
      if (it.group) {
        return '<div class="wd-sidebar-label' + (it.group === 'السجلات والتسعير' ? ' mt-3' : '') + '">' + WD.esc(it.group) + '</div>';
      }
      var activeCls = (it.id === pageId) ? ' active' : '';
      var badgeHtml = it.badgeId ? '<span class="badge bg-danger rounded-pill d-none" id="' + it.badgeId + '">0</span>' : '';
      return '<a href="' + it.href + '" class="wd-side-link' + activeCls + '">' +
        '<i class="bi ' + it.icon + '"></i><span>' + WD.esc(it.label) + '</span>' + badgeHtml +
      '</a>';
    }).join('');

    return '' +
      '<div class="wd-sidebar-head">' +
        '<div class="d-flex justify-content-between align-items-start gap-2">' +
          '<a href="dashboard.html" class="d-flex align-items-center gap-2 min-w-0 flex-grow-1 text-white text-decoration-none" title="الرئيسية والإحصائيات">' +
            '<img src="../assets/img/logo.png" alt="وصلة دم" class="wd-sidebar-logo">' +
            '<div class="min-w-0 flex-grow-1">' +
              '<small class="opacity-75 d-block lh-sm mb-1">لوحة تحكم بنك الدم</small>' +
              '<h5 class="fw-800 m-0 wd-sidebar-title" id="dashSidebarTitle">' + WD.esc(bank.name) + '</h5>' +
            '</div>' +
          '</a>' +
          '<button type="button" class="btn-close btn-close-white m-0 flex-shrink-0 d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#dashSidebar" aria-label="إغلاق"></button>' +
        '</div>' +
      '</div>' +
      '<div class="offcanvas-body p-3 d-flex flex-column">' +
        '<nav class="wd-sidebar-nav" id="sidebarNav" aria-label="القائمة الرئيسية">' +
          navHtml +
        '</nav>' +
        '<div class="wd-side-logout-wrap">' +
          '<button type="button" class="wd-side-link wd-side-logout js-bank-logout">' +
            '<i class="bi bi-box-arrow-right"></i><span>تسجيل الخروج</span>' +
          '</button>' +
        '</div>' +
      '</div>';
  }

  function buildTopbarHtml() {
    return '' +
      '<div class="d-flex align-items-center justify-content-between gap-2">' +
        '<div class="d-flex align-items-center gap-2 min-w-0">' +
          '<button class="btn btn-light border wd-icon-btn wd-menu-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dashSidebar" aria-controls="dashSidebar" aria-label="القائمة">' +
            '<i class="bi bi-list fs-4"></i>' +
            '<span class="wd-nav-badge d-none" id="menuBadge">0</span>' +
          '</button>' +
          '<div class="min-w-0">' +
            '<h1 class="h5 fw-900 m-0 text-truncate" id="topbarSectionTitle">' + WD.esc(meta.title) + '</h1>' +
            '<div class="small text-muted text-truncate d-flex flex-wrap align-items-center gap-2">' +
              '<span id="bankName" class="fw-bold text-dark">' + WD.esc(bank.name) + '</span>' +
              '<span class="d-none d-md-inline">· <i class="bi bi-bullseye text-wd"></i> <span id="bankCoverageTop">' + WD.esc(WD.coverageLabel(bank)) + '</span></span>' +
              '<span class="d-none d-xl-inline">· <i class="bi bi-arrow-repeat"></i> <span id="bankUpdated">' + WD.timeAgo(bank.updatedAt) + '</span></span>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="d-flex align-items-center gap-2 flex-shrink-0">' +
          '<a href="../index.html" target="_blank" class="btn btn-light border wd-icon-btn" title="معاينة موقع المرضى" aria-label="معاينة موقع المرضى">' +
            '<i class="bi bi-globe2 text-wd fs-5"></i>' +
          '</a>' +
          '<div class="dropdown" id="notifDropdownWrap">' +
            '<button class="btn btn-light border wd-notif-btn wd-icon-btn" type="button" id="notifBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="الإشعارات" title="الإشعارات">' +
              '<i class="bi bi-bell-fill text-wd fs-5"></i>' +
              '<span class="wd-nav-badge d-none" id="notifBadge">0</span>' +
            '</button>' +
            '<div class="dropdown-menu dropdown-menu-start shadow border-0 rounded-4 wd-notif-menu">' +
              '<div class="d-flex justify-content-between align-items-center px-2 py-2 border-bottom mb-1">' +
                '<span class="fw-800 small"><i class="bi bi-bell text-wd ms-1"></i> الإشعارات اللحظية</span>' +
                '<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small fw-bold" id="markNotifsReadBtn">تحديد الكل كمقروء</button>' +
              '</div>' +
              '<div id="notifList"></div>' +
              '<div class="border-top mt-1 pt-2 px-2 pb-1 text-center">' +
                '<a href="notifications.html" class="btn btn-sm btn-wd-light w-100 fw-bold">عرض كل الإشعارات <i class="bi bi-arrow-left ms-1"></i></a>' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<div class="dropdown">' +
            '<button class="btn btn-light border d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" title="إعدادات الحساب وملف البنك">' +
              '<i class="bi bi-hospital text-wd fs-5"></i>' +
              '<span class="d-none d-sm-inline small fw-800 text-truncate" style="max-width:190px" id="navBankUser">' + WD.esc(bank.name) + '</span>' +
              '<i class="bi bi-chevron-down small"></i>' +
            '</button>' +
            '<ul class="dropdown-menu dropdown-menu-start shadow border-0 rounded-4 p-2" style="min-width:230px">' +
              '<li><a class="dropdown-item rounded-3 fw-bold py-2" href="profile.html"><i class="bi bi-hospital-fill text-wd ms-2"></i> بيانات البنك والإعدادات</a></li>' +
              '<li><a class="dropdown-item rounded-3 py-2" href="profile.html#coverage"><i class="bi bi-bullseye text-wd ms-2"></i> نطاق استقبال الطلبات</a></li>' +
              '<li><button class="dropdown-item rounded-3 py-2" type="button" id="resetDemo"><i class="bi bi-arrow-counterclockwise ms-2"></i> استعادة البيانات التجريبية</button></li>' +
              '<li><hr class="dropdown-divider"></li>' +
              '<li><button class="dropdown-item rounded-3 text-danger fw-bold py-2 js-bank-logout" type="button"><i class="bi bi-box-arrow-right ms-2"></i> تسجيل الخروج</button></li>' +
            '</ul>' +
          '</div>' +
        '</div>' +
      '</div>';
  }

  function buildPrintHeaderHtml() {
    return '' +
      '<div class="d-flex align-items-center gap-2">' +
        '<img src="../assets/img/logo.png" alt="وصلة دم" style="width:42px;height:42px;object-fit:contain">' +
        '<div>' +
          '<div class="fw-900 fs-6" id="printBankName">' + WD.esc(bank.name) + '</div>' +
          '<div class="small text-muted" id="printBankMeta">' + WD.esc(bank.gov + ' — ' + bank.address + ' · ت: ' + bank.phone) + '</div>' +
        '</div>' +
      '</div>' +
      '<div class="text-start">' +
        '<div class="fw-800" id="printRepTitle">تقرير رسمي — منصة وصلة دم</div>' +
        '<div class="small text-muted" id="printRepMeta"></div>' +
      '</div>';
  }

  function buildMobileBarHtml() {
    return '' +
      '<span class="ic" id="sectionBarIcon"><i class="bi ' + meta.icon + '"></i></span>' +
      '<span class="flex-grow-1 text-start">' +
        '<small>الصفحة الحالية</small>' +
        '<b id="sectionBarTitle">' + WD.esc(meta.title) + '</b>' +
      '</span>' +
      '<span class="wd-section-bar-hint"><span class="badge bg-danger rounded-pill d-none" id="sectionBarBadge">0</span> كل الأقسام <i class="bi bi-grid-3x3-gap-fill"></i></span>';
  }

  function renderHeader() {
    $('#bankName').text(bank.name);
    $('#dashSidebarTitle').text(bank.name);
    $('#navBankUser').text(bank.name);
    $('#bankCoverageTop').text(WD.coverageLabel(bank));
    $('#bankUpdated').text(WD.timeAgo(bank.updatedAt));
    $('#printBankName').text(bank.name);
    $('#printBankMeta').text(bank.gov + ' — ' + bank.address + ' · ت: ' + bank.phone);
  }

  function renderBadges() {
    var newReqs = WD.requestsForBank(bank).filter(function (x) { return x.state === 'new'; }).length;
    var pendingBooks = WD.getBookings(bank.id).filter(function (b) { return b.status === 'pending'; }).length;
    var unread = WD.unreadCount('bank:' + bank.id);
    var totalAlerts = newReqs + pendingBooks;
    $('#sideReqBadge').text(newReqs).toggleClass('d-none', newReqs === 0);
    $('#sideBookBadge').text(pendingBooks).toggleClass('d-none', pendingBooks === 0);
    $('#sideNotifBadge').text(unread).toggleClass('d-none', unread === 0);
    $('#menuBadge').text(totalAlerts).toggleClass('d-none', totalAlerts === 0);
    $('#sectionBarBadge').text(totalAlerts).toggleClass('d-none', totalAlerts === 0);
  }

  function renderNotifs() {
    var to = 'bank:' + bank.id;
    var unread = WD.unreadCount(to);
    var list = WD.getNotifs(to).slice(0, 8);
    $('#notifBadge').text(unread).toggleClass('d-none', unread === 0);
    $('#sideNotifBadge').text(unread).toggleClass('d-none', unread === 0);

    if (!list.length) {
      $('#notifList').html('<div class="text-center text-muted small py-4"><i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>لا توجد إشعارات حالياً</div>');
      return;
    }

    var iconMap = {
      new_request: 'bi-broadcast',
      new_booking: 'bi-calendar2-plus',
      selected: 'bi-check2-circle',
      not_selected: 'bi-x-circle',
      cancelled: 'bi-x-circle',
      booking_done: 'bi-star-half',
      contact_ack: 'bi-headset'
    };

    $('#notifList').html(list.map(function (n) {
      var ic = iconMap[n.type] || 'bi-info-circle';
      var hrefTarget = (n.type === 'new_request') ? 'requests.html'
        : (n.type === 'contact_ack' ? 'contact.html' : 'bookings.html');
      return '<a href="' + hrefTarget + '" class="wd-notif-item js-notif-dropdown-item ' + (n.read ? '' : 'unread') + '" data-nid="' + WD.esc(n.id) + '">' +
        '<span class="ic ' + WD.esc(n.type || '') + '"><i class="bi ' + ic + '"></i></span>' +
        '<div class="flex-grow-1 min-w-0">' +
          '<b>' + WD.esc(n.title || '') + '</b>' +
          '<div class="small text-muted">' + WD.esc(n.msg || '') + '</div>' +
          '<small>' + WD.timeAgo(n.at) + '</small>' +
        '</div>' +
      '</a>';
    }).join(''));
  }

  function refreshChrome() {
    refreshBank();
    renderHeader();
    renderBadges();
    renderNotifs();
  }

  function mount() {
    var $side = $('#dashSidebar');
    if ($side.length) $side.html(buildSidebarHtml());

    var $top = $('#dashTopbar');
    if ($top.length) $top.html(buildTopbarHtml());

    var $print = $('#wdPrintHeader');
    if ($print.length) $print.html(buildPrintHeaderHtml());

    var $bar = $('#wdMobileBar');
    if ($bar.length) $bar.html(buildMobileBarHtml());

    renderHeader();
    renderBadges();
    renderNotifs();
    snapshotNotifs();

    $(document).on('click', '.js-bank-logout', function () {
      WD.logout();
      location.href = 'login.html';
    });

    $(document).on('click', '.js-notif-dropdown-item', function () {
      var nid = $(this).data('nid');
      if (nid) WD.markNotifRead(nid);
    });

    $(document).on('click', '#markNotifsReadBtn', function (e) {
      e.stopPropagation();
      WD.markNotifsRead('bank:' + bank.id);
      renderNotifs();
      renderBadges();
      refreshCallbacks.forEach(function (fn) { fn('notifs'); });
    });

    $(document).on('click', '#resetDemo', function () {
      if (!confirm('سيتم استعادة كل الأرصدة والأسعار والحجوزات والطلبات التجريبية الأصلية. متابعة؟')) return;
      WD.reset();
      localStorage.removeItem('waslet_dam_activity_' + bank.id);
      refreshChrome();
      snapshotNotifs();
      refreshCallbacks.forEach(function (fn) { fn('reset'); });
      wdToast('تمت استعادة البيانات التجريبية', 'info');
    });

    window.addEventListener('storage', function (e) {
      if ([WD.STORE_KEY, WD.BOOK_KEY, WD.REQ_KEY, WD.NOTIF_KEY].indexOf(e.key) === -1) return;
      refreshBank();
      if (e.key === WD.NOTIF_KEY) {
        WD.getNotifs('bank:' + bank.id).forEach(function (n) {
          if (!seenNotifIds[n.id] && !n.read) {
            seenNotifIds[n.id] = true;
            wdToast(n.title + (n.msg ? ' — ' + n.msg : ''), n.type === 'selected' ? 'success' : 'info');
          }
        });
      }
      renderHeader();
      renderBadges();
      renderNotifs();
      refreshCallbacks.forEach(function (fn) { fn(e.key); });
    });
  }

  $(mount);

  window.WDBankShell = {
    pageId: pageId,
    getBank: function () { return bank; },
    refreshBank: refreshBank,
    refreshChrome: refreshChrome,
    onRefresh: function (fn) { if (typeof fn === 'function') refreshCallbacks.push(fn); }
  };
})(window, jQuery);
