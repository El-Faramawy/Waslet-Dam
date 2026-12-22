/* =========================================================
   وصلة دم | Blood bank dashboard logic
   - Unified responsive sidebar + hash routing
     (#overview, #inventory, #requests, #bookings, #patients, #reports, #pricing, #profile)
   - De-duplicated topbar (Website preview icon, Notifications bell, Account dropdown -> Profile)
   - Interactive WDDataTable for Bookings
   - Un-cramped per-product pricing & rare-type differentials
   - Persistent localStorage activity audit log
   ========================================================= */
$(function () {
  'use strict';

  var bank = WD.currentBank();
  if (!bank) { location.replace('login.html'); return; }

  var SECTIONS = ['overview', 'inventory', 'requests', 'bookings', 'patients', 'reports', 'pricing', 'profile'];
  var ACTIVITY_KEY = 'waslet_dam_activity_' + bank.id;

  function loadActivity() {
    try {
      var raw = localStorage.getItem(ACTIVITY_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (e) { return []; }
  }
  function saveActivity(list) {
    try { localStorage.setItem(ACTIVITY_KEY, JSON.stringify(list)); } catch (e) {}
  }

  var state = {
    section: 'overview',
    kind: 'blood',
    tiersKind: 'blood',
    rulesKind: 'blood',
    pricesKind: 'blood',
    reqFilter: 'new',
    bookFilter: 'all',
    bookSource: 'all',
    activity: loadActivity(),
    tiersDraft: [],
    presetsDraft: [],
    activeOfferReqId: null
  };

  var STATUS = {
    pending: 'قيد الانتظار',
    accepted: 'تم القبول (بانتظار الاستلام)',
    done: 'تم التسليم',
    cancelled: 'ملغي'
  };
  var REQ_STATE_LABEL = {
    'new': 'طلب جديد',
    offered: 'بانتظار اختيار المريض',
    selected: 'تم اختياركم ✔',
    not_selected: 'اختار المريض بنكاً آخر',
    declined: 'تم الاعتذار',
    closed: 'مغلق'
  };
  var SCOPE_DESC = {
    none: 'بدون متبرعين',
    any: 'أي فصيلة / عام',
    same: 'نفس الفصيلة'
  };

  var batchModal = new bootstrap.Modal('#batchModal');
  var docsModal = new bootstrap.Modal('#docsModal');
  var offerModal = new bootstrap.Modal('#offerModal');
  var sidebarEl = document.getElementById('dashSidebar');
  var bookingsTable = null;

  var seenNotifIds = {};
  function snapshotNotifs() {
    WD.getNotifs('bank:' + bank.id).forEach(function (n) { seenNotifIds[n.id] = true; });
  }

  function refreshBank() { bank = WD.getBank(bank.id) || bank; }

  function fallbackPrice(kind, type) {
    if (bank.typePrices && bank.typePrices[kind] && bank.typePrices[kind][type] != null) {
      return bank.typePrices[kind][type];
    }
    return WD.product(kind).basePrice;
  }

  /* =========================================================
     Unified Sidebar & Hash Routing
     ========================================================= */
  function showSection(sec, pushHash) {
    if (SECTIONS.indexOf(sec) === -1) sec = 'overview';
    state.section = sec;

    $('.wd-dash-section').addClass('d-none');
    $('#sec-' + sec).removeClass('d-none');

    $('#sidebarNav .wd-side-link').removeClass('active');
    var $link = $('#sidebarNav .wd-side-link[data-section="' + sec + '"]').addClass('active');

    var title = 'الرئيسية والإحصائيات';
    var iconHtml = '<i class="bi bi-speedometer2"></i>';
    if (sec === 'profile') {
      title = 'ملف البنك ونطاق الخدمة';
      iconHtml = '<i class="bi bi-gear-fill"></i>';
    } else if ($link.length) {
      title = $link.find('span').first().text() || title;
      iconHtml = $link.find('i').first().prop('outerHTML') || iconHtml;
    }

    $('#topbarSectionTitle').text(title);
    $('#sectionBarTitle').text(title);
    $('#sectionBarIcon').html(iconHtml);

    if (pushHash && location.hash !== '#' + sec) {
      if (history.replaceState) history.replaceState(null, '', '#' + sec);
      else location.hash = sec;
    }

    if (window.WDDashAnalytics) {
      if (sec === 'overview') WDDashAnalytics.renderOverview();
      else if (sec === 'patients') WDDashAnalytics.renderPatients();
      else if (sec === 'reports') WDDashAnalytics.renderReports();
    }

    if (sidebarEl && window.innerWidth < 992) {
      var inst = bootstrap.Offcanvas.getInstance(sidebarEl);
      if (inst) inst.hide();
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  $('#sidebarNav').on('click', '.wd-side-link', function () {
    showSection($(this).data('section'), true);
  });
  $('#sidebarBrandHome').on('click', function () { showSection('overview', true); });
  $('#openProfileMenuBtn').on('click', function () { showSection('profile', true); });

  window.addEventListener('hashchange', function () {
    var h = (location.hash || '').replace('#', '');
    if (SECTIONS.indexOf(h) !== -1 && h !== state.section) showSection(h, false);
  });

  $('#logoutBtn').on('click', function () { WD.logout(); location.href = 'login.html'; });

  /* ---------- Header & KPI Stats ---------- */
  function renderHeader() {
    $('#bankName').text(bank.name);
    $('#dashSidebarTitle').text(bank.name);
    $('#navBankUser').text(bank.name);
    $('#bankCoverageTop').text(WD.coverageLabel(bank));
    $('#bankUpdated').text(WD.timeAgo(bank.updatedAt));

    // Print letterhead
    $('#printBankName').text(bank.name);
    $('#printBankMeta').text(bank.gov + ' — ' + bank.address + ' · ت: ' + bank.phone);
  }

  function renderStats() {
    var otherTotal = WD.KIND_IDS.reduce(function (sum, k) {
      return sum + (k === 'blood' ? 0 : WD.totals(bank, k));
    }, 0);
    var low = 0;
    WD.KIND_IDS.forEach(function (k) {
      WD.TYPES.forEach(function (t) {
        if (WD.stockOf(bank, k, t) <= 3) low++;
      });
    });

    var newReqs = WD.requestsForBank(bank).filter(function (x) { return x.state === 'new'; }).length;
    var pendingBooks = WD.getBookings(bank.id).filter(function (b) { return b.status === 'pending'; }).length;
    var totalAlerts = newReqs + pendingBooks;

    $('#sBlood').text(WD.totals(bank, 'blood'));
    $('#sPlasma').text(otherTotal);
    $('#sLow').text(low);
    $('#sPending').text(totalAlerts);
    $('#sideReqBadge').text(newReqs).toggleClass('d-none', newReqs === 0);
    $('#sideBookBadge').text(pendingBooks).toggleClass('d-none', pendingBooks === 0);
    $('#menuBadge').text(totalAlerts).toggleClass('d-none', totalAlerts === 0);
    $('#sectionBarBadge').text(totalAlerts).toggleClass('d-none', totalAlerts === 0);
  }

  /* ---------- Notifications Bell ---------- */
  function renderNotifs() {
    var to = 'bank:' + bank.id;
    var unread = WD.unreadCount(to);
    var list = WD.getNotifs(to).slice(0, 20);
    $('#notifBadge').text(unread).toggleClass('d-none', unread === 0);

    if (!list.length) {
      $('#notifList').html('<div class="text-center text-muted small py-4"><i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>لا توجد إشعارات حالياً</div>');
      return;
    }

    var iconMap = {
      new_request: 'bi-broadcast',
      new_booking: 'bi-calendar2-plus',
      selected: 'bi-check2-circle',
      not_selected: 'bi-x-circle',
      cancelled: 'bi-x-circle'
    };

    $('#notifList').html(list.map(function (n) {
      var ic = iconMap[n.type] || 'bi-info-circle';
      var secTarget = (n.type === 'new_request') ? 'requests' : 'bookings';
      return '<a href="#' + secTarget + '" class="wd-notif-item ' + (n.read ? '' : 'unread') + ' js-notif-link" data-section="' + secTarget + '">' +
        '<span class="ic ' + WD.esc(n.type || '') + '"><i class="bi ' + ic + '"></i></span>' +
        '<div class="flex-grow-1 min-w-0">' +
          '<b>' + WD.esc(n.title || '') + '</b>' +
          '<div class="small text-muted">' + WD.esc(n.msg || '') + '</div>' +
          '<small>' + WD.timeAgo(n.at) + '</small>' +
        '</div>' +
      '</a>';
    }).join(''));
  }

  $('#notifDropdownWrap').on('shown.bs.dropdown', function () {
    WD.markNotifsRead('bank:' + bank.id);
    $('#notifBadge').addClass('d-none').text('0');
  });

  $('#markNotifsReadBtn').on('click', function (e) {
    e.stopPropagation();
    WD.markNotifsRead('bank:' + bank.id);
    renderNotifs();
  });

  $('#notifList').on('click', '.js-notif-link', function (e) {
    e.preventDefault();
    showSection($(this).data('section'), true);
  });

  /* ---------- Dynamic Product Pills ---------- */
  function renderKindPills($wrap, name, selected) {
    $wrap.html(WD.PRODUCTS.map(function (p) {
      var id = name + '_' + p.id;
      return '<div>' +
        '<input type="radio" class="btn-check" name="' + name + '" id="' + id + '" value="' + p.id + '"' + (p.id === selected ? ' checked' : '') + '>' +
        '<label class="btn" for="' + id + '" title="' + WD.esc(p.en) + '"><i class="bi ' + p.icon + '"></i> ' + WD.esc(p.short) + '</label>' +
      '</div>';
    }).join(''));
  }

  /* =========================================================
     SECTION 1: Inventory Management Table
     ========================================================= */
  function effectivePriceLabel(kind, type) {
    var rules = WD.getRulesForProduct(bank, kind, type);
    var tiers = rules.tiers || [];
    if (!tiers.length) return fallbackPrice(kind, type).toLocaleString('ar-EG') + ' ج.م';
    var prices = tiers.map(function (tr) { return tr.pricePerBag || 0; });
    var minP = Math.min.apply(null, prices);
    var maxP = Math.max.apply(null, prices);
    return minP === maxP
      ? minP.toLocaleString('ar-EG') + ' ج.م'
      : minP.toLocaleString('ar-EG') + ' – ' + maxP.toLocaleString('ar-EG') + ' ج.م';
  }

  function invRowHtml(t) {
    var prod = WD.product(state.kind);
    var n = WD.stockOf(bank, state.kind, t);
    var lvl = WD.level(n);
    var pct = Math.min(100, Math.round(n / 25 * 100));

    return '<tr data-type="' + t + '">' +
      '<td>' +
        '<div class="d-flex align-items-center gap-2">' +
          '<span class="wd-inv-type">' + t + '</span>' +
          '<div><div class="fw-800">' + WD.esc(prod.short) + ' <span class="ltr">' + t + '</span></div>' +
          '<small class="text-muted">' + n + ' ' + WD.esc(prod.unit) + ' متوفر</small></div>' +
        '</div>' +
      '</td>' +
      '<td style="min-width:160px">' +
        '<div class="d-flex justify-content-between align-items-center small mb-1">' +
          '<span class="fw-bold ' + lvl.txt + '">' + lvl.label + '</span>' +
          '<span class="text-muted">' + pct + '%</span>' +
        '</div>' +
        '<div class="wd-level mt-0"><span class="' + lvl.bar + '" style="width:' + pct + '%"></span></div>' +
      '</td>' +
      '<td>' +
        '<div class="wd-inv-stepper">' +
          '<button type="button" class="btn-inv-plus js-step" data-delta="1" aria-label="إضافة ' + t + '"><i class="bi bi-plus-lg"></i></button>' +
          '<input type="number" min="0" max="999" class="js-qty-input" value="' + n + '" aria-label="رصيد ' + t + '">' +
          '<button type="button" class="btn-inv-minus js-step" data-delta="-1" aria-label="خصم ' + t + '"' + (n <= 0 ? ' disabled' : '') + '><i class="bi bi-dash-lg"></i></button>' +
        '</div>' +
      '</td>' +
      '<td><span class="fw-800 text-wd">' + effectivePriceLabel(state.kind, t) + '</span></td>' +
    '</tr>';
  }

  function renderInventory() {
    $('#inventoryTableBody').html(WD.TYPES.map(invRowHtml).join(''));
  }

  function updateInvRow(t) {
    var $row = $('#inventoryTableBody tr[data-type="' + t + '"]');
    if ($row.length) $row.replaceWith(invRowHtml(t));
  }

  $('#inventoryTableBody').on('click', '.js-step', function () {
    var t = $(this).closest('tr').data('type');
    var delta = +$(this).data('delta');
    var prod = WD.product(state.kind);
    var val = WD.updateStock(bank.id, state.kind, t, delta);
    refreshBank();
    updateInvRow(t);
    renderStats();
    renderHeader();
    renderRequests();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
    log(delta > 0 ? 'add' : 'sub', (delta > 0 ? 'إضافة ' : 'خصم ') + prod.unit + ' ' + prod.short + ' ' + t + ' — الرصيد الآن ' + val);
  });

  $('#inventoryTableBody').on('change', '.js-qty-input', function () {
    var t = $(this).closest('tr').data('type');
    var prod = WD.product(state.kind);
    var oldVal = WD.stockOf(bank, state.kind, t);
    var newVal = Math.max(0, parseInt(this.value, 10) || 0);
    if (newVal === oldVal) { this.value = oldVal; return; }
    WD.setStock(bank.id, state.kind, t, newVal);
    refreshBank();
    updateInvRow(t);
    renderStats();
    renderHeader();
    renderRequests();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
    log(newVal > oldVal ? 'add' : 'sub', 'تعديل رصيد ' + prod.short + ' ' + t + ' من ' + oldVal + ' إلى ' + newVal);
    wdToast('تم تحديث رصيد ' + prod.short + ' ' + t + ' إلى ' + newVal + ' ' + prod.unit);
  });

  $('#invKindPills').on('change', 'input[name="dkind"]', function () {
    state.kind = this.value;
    renderInventory();
  });

  /* ---------- Batch Stock Modal ---------- */
  $('#bKind').html(WDUI.productOptions(state.kind));
  WD.TYPES.forEach(function (t) { $('#bType').append($('<option>').val(t).text('\u200E' + t + '\u200E')); });

  function batchPreview() {
    var kind = $('#bKind').val(), t = $('#bType').val();
    var prod = WD.product(kind);
    var cur = WD.stockOf(bank, kind, t), q = Math.max(0, parseInt($('#bQty').val(), 10) || 0);
    var add = $('input[name="baction"]:checked').val() === 'add';
    var next = add ? cur + q : Math.max(0, cur - q);
    $('#bPreview').html('الرصيد الحالي لـ <b class="ltr">' + t + '</b> (' + WD.esc(prod.short) + '): <b>' + cur + '</b> ← بعد التحديث: <b class="text-wd">' + next + '</b> ' + WD.esc(prod.unit));
  }
  $('#batchModal').on('show.bs.modal', function () { $('#bKind').val(state.kind); batchPreview(); });
  $('#bKind, #bType, #bQty, input[name="baction"]').on('change input', batchPreview);

  $('#batchForm').on('submit', function (e) {
    e.preventDefault();
    var q = parseInt($('#bQty').val(), 10);
    if (!q || q < 1) { wdToast('أدخل عدداً صحيحاً', 'error'); return; }
    var kind = $('#bKind').val(), t = $('#bType').val();
    var prod = WD.product(kind);
    var add = $('input[name="baction"]:checked').val() === 'add';
    var val = WD.updateStock(bank.id, kind, t, add ? q : -q);
    refreshBank();
    if (kind !== state.kind) {
      state.kind = kind;
      $('#dkind_' + kind).prop('checked', true);
      renderInventory();
    } else {
      updateInvRow(t);
    }
    renderStats();
    renderHeader();
    renderRequests();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
    log(add ? 'add' : 'sub', (add ? 'إضافة دفعة ' : 'صرف ') + q + ' ' + prod.unit + ' ' + prod.short + ' ' + t + ' — الرصيد الآن ' + val);
    wdToast('تم تحديث رصيد ' + t + ' (' + prod.short + ') إلى ' + val + ' ' + prod.unit);
    batchModal.hide();
  });

  /* =========================================================
     SECTION 2: New Broadcast Requests (Itemized Offers)
     ========================================================= */
  function renderRequests() {
    var all = WD.requestsForBank(bank);
    var list = all.filter(function (x) {
      if (state.reqFilter === 'all') return true;
      return x.state === state.reqFilter;
    });

    if (!list.length) {
      $('#requestsGrid').html(
        '<div class="col-12"><div class="wd-empty py-4">' +
          '<div class="ic" style="width:64px;height:64px;font-size:1.7rem"><i class="bi bi-broadcast"></i></div>' +
          '<h3 class="h6 fw-800 mb-1">لا توجد طلبات مطابقة حالياً</h3>' +
          '<p class="small text-muted mb-0">تظهر هنا تلقائياً الطلبات التي تطابق رصيدك ونطاق الخدمة (' + WD.esc(WD.coverageLabel(bank)) + ').</p>' +
        '</div></div>'
      );
      return;
    }

    $('#requestsGrid').html(list.map(function (entry) {
      var req = entry.req;
      var st = entry.state;
      var itemsChips = (req.items || []).map(function (it) {
        var prod = WD.product(it.kind);
        return '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>';
      }).join(' ');

      var phoneDisplay = st === 'selected' ? req.phone : WD.maskPhone(req.phone);
      var actions = '';

      if (st === 'new') {
        actions = '<button type="button" class="btn btn-wd flex-grow-1 js-open-offer" data-id="' + req.id + '">' +
            '<i class="bi bi-check2-circle ms-1"></i> قبول وإرسال الشروط' +
          '</button>' +
          '<button type="button" class="btn btn-outline-secondary js-decline-req" data-id="' + req.id + '" title="اعتذار">اعتذار</button>';
      } else if (st === 'offered') {
        actions = '<button type="button" class="btn btn-sm btn-outline-danger js-withdraw-offer" data-id="' + req.id + '">' +
            '<i class="bi bi-arrow-counterclockwise ms-1"></i> سحب الموافقة' +
          '</button>';
      } else if (st === 'selected') {
        var bCode = (req.selected && req.selected.bookingCode) || '';
        actions = '<button type="button" class="btn btn-success flex-grow-1 js-go-bookings">' +
            '<i class="bi bi-calendar2-check ms-1"></i> عرض الحجز ' + WD.esc(bCode) + ' في الطلبات الحالية' +
          '</button>';
      }

      return '<div class="col-lg-6">' +
        '<article class="wd-req-card ' + (st === 'new' ? 'is-new' : '') + '">' +
          '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
            '<div class="d-flex flex-wrap align-items-center gap-1">' +
              '<span class="ltr fw-900 small text-wd">' + WD.esc(req.id) + '</span>' +
              '<span class="wd-status ' + st + '">' + WD.esc(REQ_STATE_LABEL[st] || st) + '</span>' +
              (req.urgency === 'urgent' ? '<span class="wd-urgent-tag"><i class="bi bi-lightning-charge-fill"></i> عاجل</span>' : '') +
            '</div>' +
            '<small class="text-muted fw-semibold">' + WD.timeAgo(req.createdAt) + '</small>' +
          '</div>' +
          '<div class="d-flex flex-wrap gap-1 mb-2">' + itemsChips + '</div>' +
          '<div class="small fw-bold mb-1">' + WD.esc(req.patient) + ' · <span class="ltr text-muted">' + WD.esc(phoneDisplay) + '</span></div>' +
          '<div class="small text-muted fw-semibold d-flex flex-wrap gap-2 mb-2">' +
            '<span><i class="bi bi-geo-alt-fill text-wd ms-1"></i>' + WD.esc(WD.govLabel(req.gov)) + '</span>' +
            '<span><i class="bi bi-signpost-2-fill text-wd ms-1"></i>' + WD.formatDistance(entry.distKm || 0) + '</span>' +
          '</div>' +
          (req.hospital ? '<div class="small text-muted mb-2"><i class="bi bi-hospital ms-1"></i>' + WD.esc(req.hospital) + '</div>' : '') +
          (st === 'selected' ? '<div class="p-2 px-3 rounded-3 bg-success-subtle text-success small fw-bold mb-2"><i class="bi bi-check-circle-fill ms-1"></i> وافق العميل على عرضكم وأصبح الطلب في «الحجوزات والطلبات الحالية».</div>' : '') +
          (st === 'offered' ? '<div class="p-2 px-3 rounded-3 bg-light small fw-semibold text-muted mb-2"><i class="bi bi-hourglass-split ms-1"></i> تم إرسال موافقتكم وشروط القبول — بانتظار اختيار المريض.</div>' : '') +
          '<div class="d-flex flex-wrap gap-2 mt-2">' +
            '<button type="button" class="btn btn-sm btn-wd-light js-preview-req-docs" data-id="' + req.id + '"><i class="bi bi-file-earmark-image ms-1"></i> المستندات</button>' +
            actions +
          '</div>' +
        '</article>' +
      '</div>';
    }).join(''));
  }

  $('#reqFilter').on('change', function () { state.reqFilter = this.value; renderRequests(); });
  $('#requestsGrid').on('click', '.js-go-bookings', function () { showSection('bookings', true); });

  $('#requestsGrid').on('click', '.js-decline-req', function () {
    var rid = $(this).data('id');
    if (!confirm('الاعتذار عن الطلب ' + rid + ' وإخفاؤه من قائمة الطلبات الجديدة؟')) return;
    WD.declineRequest(rid, bank.id);
    log('info', 'الاعتذار عن الطلب ' + rid);
    wdToast('تم الاعتذار عن الطلب', 'info');
    renderRequests();
    renderStats();
  });

  $('#requestsGrid').on('click', '.js-withdraw-offer', function () {
    var rid = $(this).data('id');
    if (!confirm('سحب موافقتكم على الطلب ' + rid + '؟')) return;
    WD.withdrawOffer(rid, bank.id);
    log('info', 'سحب الموافقة من الطلب ' + rid);
    wdToast('تم سحب العرض', 'info');
    renderRequests();
    renderStats();
  });

  $('#requestsGrid').on('click', '.js-open-offer', function () {
    var rid = $(this).data('id');
    var req = WD.getRequest(rid);
    if (!req) return;
    state.activeOfferReqId = rid;
    var totalBags = WD.itemsBags(req.items);

    $('#offerModalSub').text('الطلب ' + req.id + ' · ' + req.patient + ' · ' + WD.govLabel(req.gov));
    $('#offerReqSummary').html(
      '<div class="fw-800 mb-1">المطلوب: ' + WD.esc(WD.itemsText(req.items)) + ' (إجمالي: ' + totalBags + ')</div>' +
      (req.hospital ? '<div class="text-muted">' + WD.esc(req.hospital) + '</div>' : '')
    );

    $('#offerItemsWrap').html((req.items || []).map(function (it, itemIdx) {
      var prod = WD.product(it.kind);
      var info = WD.getRulesForProduct(bank, it.kind, it.type);
      var tiersHtml = info.tiers.map(function (t, ti) {
        var sub = t.pricePerBag * it.bags;
        var cid = 'off_i' + itemIdx + '_t' + ti;
        return '<label class="d-flex align-items-start gap-2 p-2 px-3 rounded-3 border bg-white" style="cursor:pointer" for="' + cid + '">' +
          '<input class="form-check-input mt-1 js-offer-item-tier" data-item-idx="' + itemIdx + '" type="checkbox" id="' + cid + '" value="' + WD.esc(t.id) + '" checked>' +
          '<div class="flex-grow-1">' +
            '<div class="d-flex justify-content-between align-items-center flex-wrap gap-1">' +
              '<b class="small">' + WD.esc(t.title) + '</b>' +
              '<span class="fw-900 text-wd">' + sub.toLocaleString('ar-EG') + ' ج.م' + (it.bags > 1 ? ' <small class="text-muted fw-semibold">(' + t.pricePerBag.toLocaleString('ar-EG') + ' × ' + it.bags + ')</small>' : '') + '</span>' +
            '</div>' +
            '<small class="text-muted">' + WD.esc(WD.formatDonorReq(t, it.bags)) + '</small>' +
          '</div>' +
        '</label>';
      }).join('');

      return '<div class="wd-offer-item-box">' +
        '<div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">' +
          '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.label) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>' +
          '<small class="text-muted fw-bold">بند #' + (itemIdx + 1) + '</small>' +
        '</div>' +
        '<div class="d-flex flex-column gap-2">' + tiersHtml + '</div>' +
        (info.termText ? '<div class="wd-item-term-note"><i class="bi bi-shield-check text-wd flex-shrink-0"></i><span>' + WD.esc(info.termText) + '</span></div>' : '') +
      '</div>';
    }).join(''));

    $('#offerEta').val('0');
    $('#offerNote').val('');
    offerModal.show();
  });

  $('#offerForm').on('submit', function (e) {
    e.preventDefault();
    if (!state.activeOfferReqId) return;
    var req = WD.getRequest(state.activeOfferReqId);
    if (!req) return;

    var itemTierIds = {};
    for (var i = 0; i < (req.items || []).length; i++) {
      var ids = [];
      $('#offerItemsWrap .js-offer-item-tier[data-item-idx="' + i + '"]:checked').each(function () {
        ids.push(this.value);
      });
      if (!ids.length) {
        wdToast('اختر خيار قبول واحداً على الأقل للبند #' + (i + 1), 'error');
        return;
      }
      itemTierIds[i] = ids;
    }

    var res = WD.sendOffer(state.activeOfferReqId, bank.id, {
      itemTierIds: itemTierIds,
      etaMin: parseInt($('#offerEta').val(), 10) || 0,
      note: $.trim($('#offerNote').val())
    });
    if (res.error) { wdToast(res.error, 'error'); return; }

    log('info', 'إرسال موافقة وعرض للطلب ' + state.activeOfferReqId);
    wdToast('تم إرسال موافقتكم وشروط القبول للمريض — سيصلك إشعار إذا اختار بنككم');
    offerModal.hide();
    renderRequests();
    renderStats();
  });

  $('#requestsGrid').on('click', '.js-preview-req-docs', function () {
    var req = WD.getRequest($(this).data('id'));
    if (!req) return;
    var letter = WD.resolveDoc(req, 'letter', req.patient);
    var idDoc = WD.resolveDoc(req, 'id', req.patient);
    $('#docsModalTitle').text('مستندات الطلب ' + req.id);
    $('#docsModalSub').text('المريض: ' + req.patient + ' · ' + WD.govLabel(req.gov));
    $('#previewLetterImg').attr('src', letter.url);
    $('#previewLetterName').text(letter.name);
    $('#previewIdImg').attr('src', idDoc.url);
    $('#previewIdName').text(idDoc.name);
    $('#docsModalOrderInfo').html(
      '<div><b>المطلوب:</b> ' + WD.esc(WD.itemsText(req.items)) + '</div>' +
      (req.hospital ? '<div><b>المستشفى / ملاحظات:</b> ' + WD.esc(req.hospital) + '</div>' : '')
    );
    $('#docsModalActions').empty();
    docsModal.show();
  });

  /* =========================================================
     SECTION 3: Current & Direct Bookings (WDDataTable)
     ========================================================= */
  function bookingByCode(code) {
    return WD.getBookings(bank.id).filter(function (b) { return b.code === code; })[0] || null;
  }

  function formatOptionSummary(b) {
    var donorTxt = b.donorGroups && b.donorGroups.length
      ? WD.formatDonorGroups(b.donorGroups)
      : (b.donorsRequired ? b.donorsRequired + ' متبرع (' + WD.esc(b.donorScope || '') + ')' : 'بدون متبرعين');
    if (b.tierTitle) {
      return '<div class="fw-bold text-wd">' + (b.total || 0).toLocaleString('ar-EG') + ' ج.م</div>' +
        '<small class="text-muted">' + WD.esc(donorTxt) + '</small>';
    }
    return b.option === 'paid'
      ? '<div class="fw-bold text-wd">' + (b.total || 0).toLocaleString('ar-EG') + ' ج.م</div><small class="text-muted">دفع رسوم الكيس</small>'
      : '<div class="fw-bold">بدون رسوم</div><small class="text-muted">إحضار متبرع بديل</small>';
  }

  function initBookingsTable() {
    bookingsTable = WDDataTable.create({
      container: '#bookingsDT',
      searchPlaceholder: 'بحث برقم الحجز أو اسم المريض أو الموبايل...',
      defaultSort: { key: 'createdAt', dir: 'desc' },
      pageSize: 10,
      emptyText: 'لا توجد طلبات حجز مطابقة',
      searchMatch: function (b, q) {
        var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
        return (b.code || '').toLowerCase().indexOf(q) !== -1 ||
               (b.patient || '').toLowerCase().indexOf(q) !== -1 ||
               (b.phone || '').indexOf(q) !== -1 ||
               WD.itemsText(items).toLowerCase().indexOf(q) !== -1;
      },
      columns: [
        {
          key: 'createdAt',
          label: 'رقم الحجز والتاريخ',
          sortable: true,
          sortValue: function (b) { return b.createdAt || 0; },
          render: function (b) {
            var sourceChip = b.source === 'request'
              ? '<div class="mt-1"><span class="wd-chip py-0 px-2 small"><i class="bi bi-broadcast text-wd"></i> طلب موحّد ' + WD.esc(b.requestId || '') + '</span></div>'
              : '';
            return '<span class="ltr fw-bold small">' + WD.esc(b.code) + '</span>' +
              '<div class="small text-muted">' + WD.timeAgo(b.createdAt) + '</div>' + sourceChip;
          }
        },
        {
          key: 'patient',
          label: 'المريض',
          sortable: true,
          sortValue: function (b) { return b.patient || ''; },
          render: function (b) {
            return '<div class="fw-bold">' + WD.esc(b.patient) + '</div>' +
              '<div class="small text-muted"><span class="ltr">' + WD.esc(b.phone) + '</span></div>';
          }
        },
        {
          key: 'bags',
          label: 'المشتقات والكمية',
          sortable: true,
          sortValue: function (b) { return parseInt(b.bags, 10) || 0; },
          render: function (b) {
            var itemsArr = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
            return itemsArr.map(function (it) {
              var extra = it.tierTitle ? ' — ' + (it.subtotal || 0).toLocaleString('ar-EG') + ' ج.م' : '';
              return '<div class="mb-1"><span class="wd-chip red">' + WD.esc(WD.kindShort(it.kind)) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>' +
                (extra ? ' <small class="text-muted fw-bold">' + WD.esc(extra) + '</small>' : '') + '</div>';
            }).join('') + '<small class="text-muted">إجمالي: ' + b.bags + ' وحدة</small>';
          }
        },
        {
          key: 'total',
          label: 'الإجمالي والمتبرعون',
          sortable: true,
          sortValue: function (b) { return parseInt(b.total, 10) || 0; },
          render: function (b) { return formatOptionSummary(b); }
        },
        {
          key: 'docs',
          label: 'المستندات',
          className: 'no-print',
          tdClass: 'no-print',
          render: function (b) {
            return '<button type="button" class="btn btn-sm btn-wd-light js-preview-docs" data-code="' + WD.esc(b.code) + '"><i class="bi bi-file-earmark-image ms-1"></i> المستندات</button>';
          }
        },
        {
          key: 'status',
          label: 'الحالة',
          sortable: true,
          sortValue: function (b) { return b.status || ''; },
          render: function (b) {
            return '<span class="wd-status ' + b.status + '">' + (STATUS[b.status] || b.status) + '</span>';
          }
        },
        {
          key: 'actions',
          label: 'إجراءات',
          className: 'no-print',
          tdClass: 'no-print',
          render: function (b) {
            if (b.status === 'pending') {
              return '<div class="d-flex gap-1">' +
                '<button class="btn btn-sm btn-primary js-accept" data-code="' + WD.esc(b.code) + '" title="قبول الطلب"><i class="bi bi-hand-thumbs-up-fill"></i> قبول</button>' +
                '<button class="btn btn-sm btn-success js-done" data-code="' + WD.esc(b.code) + '" title="تأكيد التسليم"><i class="bi bi-check-lg"></i></button>' +
                '<button class="btn btn-sm btn-outline-secondary js-cancel" data-code="' + WD.esc(b.code) + '" title="إلغاء وإرجاع للرصيد"><i class="bi bi-x-lg"></i></button>' +
              '</div>';
            }
            if (b.status === 'accepted') {
              return '<div class="d-flex gap-1">' +
                '<button class="btn btn-sm btn-success js-done" data-code="' + WD.esc(b.code) + '" title="تأكيد التسليم"><i class="bi bi-check2-circle ms-1"></i> تسليم</button>' +
                '<button class="btn btn-sm btn-outline-secondary js-cancel" data-code="' + WD.esc(b.code) + '" title="إلغاء وإرجاع للرصيد"><i class="bi bi-x-lg"></i></button>' +
              '</div>';
            }
            return '<span class="text-muted small">—</span>';
          }
        }
      ]
    });
  }

  function renderBookings() {
    if (!bookingsTable) initBookingsTable();
    var list = WD.getBookings(bank.id).filter(function (b) {
      if (state.bookFilter !== 'all' && b.status !== state.bookFilter) return false;
      if (state.bookSource !== 'all') {
        var src = b.source === 'request' ? 'request' : 'direct';
        if (src !== state.bookSource) return false;
      }
      return true;
    });
    bookingsTable.setData(list);
  }

  function handleAccept(code) {
    var b = WD.setBookingStatus(code, 'accepted');
    if (!b) return;
    log('info', 'قبول طلب الحجز ' + b.code + ' للمريض ' + b.patient);
    wdToast('تم قبول الطلب ' + b.code + ' وبانتظار حضور المريض للاستلام');
    renderBookings();
    renderStats();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
  }

  function handleDone(code) {
    var b = WD.setBookingStatus(code, 'done');
    if (!b) return;
    log('info', 'تأكيد تسليم الحجز ' + b.code + ' للمريض ' + b.patient);
    wdToast('تم تأكيد تسليم الحجز ' + b.code);
    renderBookings();
    renderStats();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
  }

  function handleCancel(code) {
    if (!confirm('إلغاء الحجز ' + code + ' وإرجاع الأكياس إلى الرصيد؟')) return;
    var b = WD.setBookingStatus(code, 'cancelled');
    if (!b) return;
    var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
    items.forEach(function (it) { WD.updateStock(bank.id, it.kind, it.type, it.bags); });
    refreshBank();
    items.forEach(function (it) { if (it.kind === state.kind) updateInvRow(it.type); });
    log('add', 'إلغاء الحجز ' + b.code + ' وإرجاع ' + b.bags + ' وحدة إلى الرصيد');
    wdToast('تم الإلغاء وإرجاع ' + b.bags + ' وحدة للرصيد', 'info');
    renderBookings();
    renderRequests();
    renderStats();
    renderHeader();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
  }

  $('#bookFilter').on('change', function () { state.bookFilter = this.value; renderBookings(); });
  $('#bookSourceFilter').on('change', function () { state.bookSource = this.value; renderBookings(); });
  $('#bookingsDT').on('click', '.js-accept', function () { handleAccept($(this).data('code')); });
  $('#bookingsDT').on('click', '.js-done', function () { handleDone($(this).data('code')); });
  $('#bookingsDT').on('click', '.js-cancel', function () { handleCancel($(this).data('code')); });

  $('#bookingsDT').on('click', '.js-preview-docs', function () {
    var b = bookingByCode($(this).data('code'));
    if (!b) return;

    var letter = WD.resolveDoc(b, 'letter', b.patient);
    var idDoc = WD.resolveDoc(b, 'id', b.patient);

    $('#docsModalTitle').text('مستندات الطلب ' + b.code);
    $('#docsModalSub').text('المريض: ' + b.patient + ' · ' + b.phone);
    $('#previewLetterImg').attr('src', letter.url);
    $('#previewLetterName').text(letter.name);
    $('#previewIdImg').attr('src', idDoc.url);
    $('#previewIdName').text(idDoc.name);

    var itemsArr = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
    var itemsDetail = itemsArr.map(function (it) {
      var line = '<b>' + WD.esc(WD.kindShort(it.kind)) + ' ' + it.type + ' ×' + it.bags + '</b>';
      if (it.tierTitle) {
        line += ' — ' + WD.esc(it.tierTitle) + ' (' + (it.subtotal || 0).toLocaleString('ar-EG') + ' ج.م' +
          (it.donorsRequired ? ' + ' + WD.formatDonorsCount(it.donorsRequired) : '') + ')';
      }
      return '<div>• ' + line + '</div>';
    }).join('');
    var donorSummary = b.donorGroups && b.donorGroups.length ? WD.formatDonorGroups(b.donorGroups) : (b.donorsRequired ? b.donorsRequired + ' متبرع (' + (b.donorScope || '') + ')' : 'بدون متبرعين');

    $('#docsModalOrderInfo').html(
      '<div class="mb-2"><b>تفاصيل البنود:</b>' + itemsDetail + '</div>' +
      '<div><b>الإجمالي الكلي:</b> ' + (b.total || 0).toLocaleString('ar-EG') + ' ج.م · <b>المتبرعون:</b> ' + WD.esc(donorSummary) + '</div>' +
      (b.hospital ? '<div class="mt-1"><b>المستشفى المعالج / ملاحظات:</b> ' + WD.esc(b.hospital) + '</div>' : '')
    );

    var modalBtns = '';
    if (b.status === 'pending') {
      modalBtns = '<button type="button" class="btn btn-primary js-modal-accept" data-code="' + WD.esc(b.code) + '"><i class="bi bi-hand-thumbs-up-fill ms-1"></i> قبول الطلب</button>' +
        '<button type="button" class="btn btn-success js-modal-done" data-code="' + WD.esc(b.code) + '"><i class="bi bi-check2-circle ms-1"></i> تأكيد التسليم</button>';
    } else if (b.status === 'accepted') {
      modalBtns = '<button type="button" class="btn btn-success js-modal-done" data-code="' + WD.esc(b.code) + '"><i class="bi bi-check2-circle ms-1"></i> تأكيد التسليم</button>';
    }
    $('#docsModalActions').html(modalBtns);
    docsModal.show();
  });

  $('#docsModalActions').on('click', '.js-modal-accept', function () { handleAccept($(this).data('code')); docsModal.hide(); });
  $('#docsModalActions').on('click', '.js-modal-done', function () { handleDone($(this).data('code')); docsModal.hide(); });

  /* =========================================================
     SECTION 6: Pricing, Per-Product Tiers & Per-Type Rules
     ========================================================= */
  function renderTiersEditor() {
    $('#saveTiersKindLabel').text(WD.kindShort(state.tiersKind));
    $('#tiersEditor').html(state.tiersDraft.map(function (t, idx) {
      return '<div class="wd-tier-edit-row" data-idx="' + idx + '">' +
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<span class="small fw-800 text-wd">خيار #' + (idx + 1) + ' (' + WD.esc(WD.kindShort(state.tiersKind)) + ')</span>' +
          (state.tiersDraft.length > 1
            ? '<button type="button" class="btn btn-sm btn-outline-danger border-0 js-del-tier" title="حذف الخيار"><i class="bi bi-trash"></i></button>'
            : '') +
        '</div>' +
        '<div class="row g-2">' +
          '<div class="col-md-5">' +
            '<label class="form-label small mb-1">عنوان الخيار</label>' +
            '<input type="text" class="form-control form-control-sm js-t-title" value="' + WD.esc(t.title) + '" required>' +
          '</div>' +
          '<div class="col-4 col-md-2">' +
            '<label class="form-label small mb-1">السعر / وحدة</label>' +
            '<input type="number" min="0" class="form-control form-control-sm js-t-price" value="' + t.pricePerBag + '" required>' +
          '</div>' +
          '<div class="col-4 col-md-2">' +
            '<label class="form-label small mb-1">المتبرعون</label>' +
            '<input type="number" min="0" max="20" class="form-control form-control-sm js-t-donors" value="' + t.donorsPerBag + '" required>' +
          '</div>' +
          '<div class="col-4 col-md-3">' +
            '<label class="form-label small mb-1">نوع المتبرعين</label>' +
            '<select class="form-select form-select-sm js-t-scope">' +
              '<option value="none"' + (t.donorScope === 'none' ? ' selected' : '') + '>بدون متبرعين</option>' +
              '<option value="any"' + (t.donorScope === 'any' ? ' selected' : '') + '>أي فصيلة / عام</option>' +
              '<option value="same"' + (t.donorScope === 'same' ? ' selected' : '') + '>نفس الفصيلة</option>' +
            '</select>' +
          '</div>' +
        '</div>' +
      '</div>';
    }).join(''));
  }

  function syncDraftFromDOM() {
    var arr = [];
    $('#tiersEditor .wd-tier-edit-row').each(function (idx) {
      var $r = $(this);
      var scope = $r.find('.js-t-scope').val();
      var donors = scope === 'none' ? 0 : Math.max(0, parseInt($r.find('.js-t-donors').val(), 10) || 0);
      var existing = state.tiersDraft[idx];
      arr.push({
        id: (existing && existing.id) || ('tier_' + Date.now() + '_' + idx),
        title: $.trim($r.find('.js-t-title').val()) || ('خيار ' + (idx + 1)),
        badge: existing ? existing.badge : '',
        pricePerBag: Math.max(0, parseInt($r.find('.js-t-price').val(), 10) || 0),
        donorsPerBag: donors,
        donorScope: donors === 0 ? 'none' : scope,
        donorDesc: SCOPE_DESC[donors === 0 ? 'none' : scope]
      });
    });
    state.tiersDraft = arr;
  }

  $('#tiersKindPills').on('change', 'input[name="tkind"]', function () {
    state.tiersKind = this.value;
    state.tiersDraft = JSON.parse(JSON.stringify(WD.getBankTiers(bank, state.tiersKind)));
    renderTiersEditor();
  });

  $('#addTierBtn').on('click', function () {
    syncDraftFromDOM();
    state.tiersDraft.push({ id: 'tier_' + Date.now(), title: 'خيار شراء جديد', badge: '', pricePerBag: WD.product(state.tiersKind).basePrice, donorsPerBag: 1, donorScope: 'same', donorDesc: SCOPE_DESC.same });
    renderTiersEditor();
  });

  $('#tiersEditor').on('click', '.js-del-tier', function () {
    syncDraftFromDOM();
    var idx = +$(this).closest('.wd-tier-edit-row').data('idx');
    if (state.tiersDraft.length <= 1) return;
    state.tiersDraft.splice(idx, 1);
    renderTiersEditor();
  });

  $('#tiersEditor').on('change', '.js-t-scope', function () {
    var $row = $(this).closest('.wd-tier-edit-row');
    if (this.value === 'none') $row.find('.js-t-donors').val(0);
    else if (+$row.find('.js-t-donors').val() === 0) $row.find('.js-t-donors').val(1);
  });

  $('#tiersTermsForm').on('submit', function (e) {
    e.preventDefault();
    syncDraftFromDOM();
    if (!state.tiersDraft.length) { wdToast('يجب وجود خيار شراء واحد على الأقل', 'error'); return; }
    WD.updateBank(bank.id, function (b) {
      if (!b.productTiers) b.productTiers = {};
      b.productTiers[state.tiersKind] = state.tiersDraft;
      if (state.tiersKind === 'blood') b.tiers = state.tiersDraft;
      b.termsText = $.trim($('#bankTermsText').val());
    });
    refreshBank();
    renderInventory();
    renderTypeRules();
    renderHeader();
    log('info', 'تحديث خيارات الشراء والمتبرعين لمشتق ' + WD.kindShort(state.tiersKind));
    wdToast('تم حفظ خيارات ' + WD.kindShort(state.tiersKind) + ' والشروط العامة بنجاح');
  });

  /* Per-Blood-Type Rules Assignment */
  function renderTypeRules() {
    var tiers = WD.getBankTiers(bank, state.rulesKind);
    var presets = bank.termPresets || [];
    var rulesMap = (bank.typeRules && bank.typeRules[state.rulesKind]) || {};

    $('#typeRulesBody').html(WD.TYPES.map(function (t) {
      var rule = rulesMap[t] || { tierIds: tiers.map(function (x) { return x.id; }), presetId: '', customTerm: '' };
      var tierChecks = tiers.map(function (tr, i) {
        var checked = !rule.tierIds || !rule.tierIds.length || rule.tierIds.indexOf(tr.id) !== -1;
        var cid = 'tr_' + state.rulesKind + '_' + t.replace('+', 'p').replace('-', 'm') + '_' + i;
        return '<div class="form-check form-check-inline m-0">' +
          '<input class="form-check-input js-rule-tier" type="checkbox" id="' + cid + '" value="' + WD.esc(tr.id) + '"' + (checked ? ' checked' : '') + '>' +
          '<label class="form-check-label small fw-bold" for="' + cid + '">' + WD.esc(tr.title) + '</label>' +
        '</div>';
      }).join('');

      var presetOpts = '<option value="">— بدون قالب (الشروط العامة) —</option>' +
        presets.map(function (p) {
          return '<option value="' + WD.esc(p.id) + '"' + (rule.presetId === p.id ? ' selected' : '') + '>' + WD.esc(p.name) + '</option>';
        }).join('');

      return '<tr data-type="' + t + '">' +
        '<td><span class="wd-inv-type" style="width:40px;height:40px;font-size:.98rem">' + t + '</span></td>' +
        '<td><div class="d-flex flex-column gap-1">' + tierChecks + '</div></td>' +
        '<td><select class="form-select form-select-sm js-rule-preset">' + presetOpts + '</select></td>' +
        '<td><input type="text" class="form-control form-control-sm js-rule-custom" value="' + WD.esc(rule.customTerm || '') + '" placeholder="شرط إضافي خاص بهذه الفصيلة..."></td>' +
      '</tr>';
    }).join(''));
  }

  $('#rulesKindPills').on('change', 'input[name="rkind"]', function () {
    state.rulesKind = this.value;
    renderTypeRules();
  });

  $('#typeRulesForm').on('submit', function (e) {
    e.preventDefault();
    var updated = {};
    $('#typeRulesBody tr').each(function () {
      var $tr = $(this);
      var t = $tr.data('type');
      var ids = [];
      $tr.find('.js-rule-tier:checked').each(function () { ids.push(this.value); });
      updated[t] = {
        tierIds: ids,
        presetId: $tr.find('.js-rule-preset').val(),
        customTerm: $.trim($tr.find('.js-rule-custom').val())
      };
    });
    WD.updateBank(bank.id, function (b) {
      if (!b.typeRules) b.typeRules = {};
      b.typeRules[state.rulesKind] = updated;
    });
    refreshBank();
    renderHeader();
    log('info', 'تحديث شروط الفصائل لمشتق ' + WD.kindShort(state.rulesKind));
    wdToast('تم حفظ شروط فصائل ' + WD.kindShort(state.rulesKind) + ' بنجاح');
  });

  /* Reusable Term Presets Library */
  function renderPresetsEditor() {
    $('#presetsEditor').html(state.presetsDraft.map(function (p, idx) {
      return '<div class="col-md-6"><div class="wd-tier-edit-row h-100" data-pidx="' + idx + '">' +
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<span class="small fw-800 text-wd">قالب شرط #' + (idx + 1) + '</span>' +
          (state.presetsDraft.length > 1
            ? '<button type="button" class="btn btn-sm btn-outline-danger border-0 js-del-preset" title="حذف القالب"><i class="bi bi-trash"></i></button>'
            : '') +
        '</div>' +
        '<div class="mb-2">' +
          '<input type="text" class="form-control form-control-sm js-p-name" value="' + WD.esc(p.name) + '" placeholder="اسم القالب" required>' +
        '</div>' +
        '<textarea class="form-control form-control-sm js-p-text" rows="2" placeholder="نص الشرط الذي يظهر للمريض..." required>' + WD.esc(p.text) + '</textarea>' +
      '</div></div>';
    }).join(''));
  }

  function syncPresetsFromDOM() {
    var arr = [];
    $('#presetsEditor .wd-tier-edit-row').each(function (idx) {
      var $r = $(this);
      var existing = state.presetsDraft[idx];
      arr.push({
        id: (existing && existing.id) || ('preset_' + Date.now() + '_' + idx),
        name: $.trim($r.find('.js-p-name').val()) || ('قالب ' + (idx + 1)),
        text: $.trim($r.find('.js-p-text').val())
      });
    });
    state.presetsDraft = arr;
  }

  $('#addPresetBtn').on('click', function () {
    syncPresetsFromDOM();
    state.presetsDraft.push({ id: 'preset_' + Date.now(), name: 'قالب شروط جديد', text: '' });
    renderPresetsEditor();
  });

  $('#presetsEditor').on('click', '.js-del-preset', function () {
    syncPresetsFromDOM();
    var idx = +$(this).closest('.wd-tier-edit-row').data('pidx');
    if (state.presetsDraft.length <= 1) return;
    state.presetsDraft.splice(idx, 1);
    renderPresetsEditor();
  });

  $('#presetsForm').on('submit', function (e) {
    e.preventDefault();
    syncPresetsFromDOM();
    WD.updateBank(bank.id, function (b) { b.termPresets = state.presetsDraft; });
    refreshBank();
    renderPresetsEditor();
    renderTypeRules();
    renderHeader();
    log('info', 'تحديث مكتبة قوالب الشروط (' + bank.termPresets.length + ' قوالب)');
    wdToast('تم حفظ مكتبة قوالب الشروط بنجاح');
  });

  /* Un-cramped Per-Product Rare Type Differentials (#sub-prices) */
  function updateDiffBadgesInDOM() {
    var minVal = Infinity;
    $('#typePricesBody .js-tp-input').each(function () {
      var v = Math.max(0, parseInt(this.value, 10) || 0);
      if (v < minVal) minVal = v;
    });
    if (!isFinite(minVal)) minVal = 0;
    $('#typePricesBody tr').each(function () {
      var v = Math.max(0, parseInt($(this).find('.js-tp-input').val(), 10) || 0);
      var diff = Math.max(0, v - minVal);
      $(this).find('.js-tp-diff').html(
        diff > 0
          ? '<span class="wd-chip red py-0 px-2">+' + diff.toLocaleString('ar-EG') + ' ج.م على الخيارات</span>'
          : '<span class="text-muted small">بدون زيادة (السعر الأساسي)</span>'
      );
    });
  }

  function renderTypePrices() {
    var k = state.pricesKind;
    $('#savePricesKindLabel').text(WD.kindShort(k));
    var vals = WD.TYPES.map(function (t) { return fallbackPrice(k, t); });
    var minVal = Math.min.apply(null, vals);

    $('#typePricesBody').html(WD.TYPES.map(function (t, i) {
      var val = vals[i];
      var diff = Math.max(0, val - minVal);
      return '<tr>' +
        '<td><span class="wd-inv-type" style="width:40px;height:40px;font-size:.95rem">' + t + '</span></td>' +
        '<td style="max-width:180px"><input type="number" min="0" class="form-control form-control-sm js-tp-input" data-type="' + t + '" value="' + val + '" required></td>' +
        '<td class="js-tp-diff">' + (diff > 0
          ? '<span class="wd-chip red py-0 px-2">+' + diff.toLocaleString('ar-EG') + ' ج.م على الخيارات</span>'
          : '<span class="text-muted small">بدون زيادة (السعر الأساسي)</span>') + '</td>' +
      '</tr>';
    }).join(''));
  }

  $('#pricesKindPills').on('change', 'input[name="pkind"]', function () {
    state.pricesKind = this.value;
    renderTypePrices();
  });

  $('#typePricesBody').on('input', '.js-tp-input', updateDiffBadgesInDOM);

  $('#typePricesForm').on('submit', function (e) {
    e.preventDefault();
    var k = state.pricesKind;
    var map = {};
    var sum = 0;
    $('#typePricesBody .js-tp-input').each(function () {
      var t = $(this).data('type');
      var v = Math.max(0, parseInt(this.value, 10) || 0);
      map[t] = v;
      sum += v;
    });
    WD.updateBank(bank.id, function (b) {
      if (!b.typePrices) b.typePrices = {};
      b.typePrices[k] = map;
      if (k === 'blood' || k === 'plasma') {
        if (!b.price) b.price = {};
        b.price[k] = Math.round(sum / WD.TYPES.length);
      }
    });
    refreshBank();
    renderInventory();
    renderTypePrices();
    renderHeader();
    log('info', 'تحديث فروق أسعار فصائل ' + WD.kindShort(k));
    wdToast('تم حفظ فروق أسعار فصائل ' + WD.kindShort(k) + ' بنجاح');
  });

  function renderPricingAndTerms() {
    renderTypePrices();
    state.tiersDraft = JSON.parse(JSON.stringify(WD.getBankTiers(bank, state.tiersKind)));
    state.presetsDraft = JSON.parse(JSON.stringify(bank.termPresets || []));
    renderTiersEditor();
    renderPresetsEditor();
    renderTypeRules();
    $('#bankTermsText').val(bank.termsText || '');
  }

  /* =========================================================
     SECTION 7: Bank Profile & Service Coverage Area
     ========================================================= */
  WD.GOV_INFO.forEach(function (g) { $('#profGov').append($('<option>').val(g.name).text(WD.govLabel(g.name))); });

  function renderCovGovGrid(selected) {
    selected = selected || [bank.gov];
    $('#covGovGrid').html(WD.GOV_INFO.map(function (g, idx) {
      var id = 'cov_gov_' + idx;
      var checked = selected.indexOf(g.name) !== -1;
      return '<div>' +
        '<input type="checkbox" class="btn-check js-cov-gov" id="' + id + '" value="' + WD.esc(g.name) + '"' + (checked ? ' checked' : '') + '>' +
        '<label class="wd-check-card py-2 px-3" for="' + id + '"><i class="bi bi-geo-alt"></i><span>' + WD.esc(WD.govLabel(g.name)) + '</span></label>' +
      '</div>';
    }).join(''));
  }

  function updateRadiusPreview() {
    var r = Math.max(5, Math.min(300, parseInt($('#covRadiusKm').val(), 10) || 50));
    var lat = parseFloat($('#profLat').val());
    var lng = parseFloat($('#profLng').val());
    var origin = (isFinite(lat) && isFinite(lng)) ? { lat: lat, lng: lng } : { lat: bank.lat, lng: bank.lng };
    var covered = WD.GOV_INFO.filter(function (g) {
      return WD.distanceKm(origin, g) <= r;
    }).map(function (g) { return g.name; });
    $('#covRadiusPreview').text(covered.length
      ? 'يغطي تقريباً: ' + covered.slice(0, 6).join('، ') + (covered.length > 6 ? ' (+' + (covered.length - 6) + ')' : '')
      : 'لا يقع مركز محافظة داخل النطاق — يطابق أي مريض قريب بـ GPS');
  }

  function toggleCovPanels() {
    var mode = $('input[name="covMode"]:checked').val();
    $('#covGovPanel').toggleClass('d-none', mode !== 'gov');
    $('#covRadiusPanel').toggleClass('d-none', mode !== 'radius');
    if (mode === 'radius') updateRadiusPreview();
  }

  function renderProfile() {
    $('#profName').val(bank.name || '');
    $('#profHospital').val(bank.hospitalName || '');
    $('#profGov').val(bank.gov || '');
    $('#profAddress').val(bank.address || '');
    $('#profPhone').val(bank.phone || '');
    $('#profPhoneAlt').val(bank.phoneAlt || '');
    $('#profHours').val(bank.hours || '');
    $('#profEmail').val(bank.email || '');
    $('#profCode').val(bank.username || '');

    var cov = bank.coverage || { mode: 'gov', govs: [bank.gov], radiusKm: 100 };
    $('#' + (cov.mode === 'radius' ? 'covModeRadius' : 'covModeGov')).prop('checked', true);
    renderCovGovGrid(cov.govs);
    $('#covRadiusKm, #covRadiusRange').val(cov.radiusKm || 100);
    $('#profLat').val(bank.lat);
    $('#profLng').val(bank.lng);
    toggleCovPanels();
  }

  $('input[name="covMode"]').on('change', toggleCovPanels);
  $('#covRadiusRange').on('input', function () { $('#covRadiusKm').val(this.value); updateRadiusPreview(); });
  $('#covRadiusKm').on('input', function () { $('#covRadiusRange').val(this.value); updateRadiusPreview(); });
  $('#profLat, #profLng').on('input', updateRadiusPreview);
  $('.js-radius-preset').on('click', function () {
    var km = $(this).data('km');
    $('#covRadiusKm, #covRadiusRange').val(km);
    updateRadiusPreview();
  });

  $('#profGpsBtn').on('click', function () {
    if (!navigator.geolocation) { wdToast('المتصفح لا يدعم تحديد الموقع', 'error'); return; }
    var $btn = $(this).prop('disabled', true);
    navigator.geolocation.getCurrentPosition(function (pos) {
      $('#profLat').val(pos.coords.latitude.toFixed(4));
      $('#profLng').val(pos.coords.longitude.toFixed(4));
      $btn.prop('disabled', false);
      updateRadiusPreview();
      wdToast('تم تحديث إحداثيات المستشفى');
    }, function () {
      $btn.prop('disabled', false);
      wdToast('تعذر تحديد الموقع الحالي', 'error');
    }, { timeout: 8000 });
  });

  $('#profileForm').on('submit', function (e) {
    e.preventDefault();
    $(this).addClass('was-validated');
    if (!this.checkValidity()) { wdToast('برجاء استكمال جميع الحقول المطلوبة', 'error'); return; }

    var covMode = $('input[name="covMode"]:checked').val() || 'gov';
    var covGovs = [];
    $('#covGovGrid .js-cov-gov:checked').each(function () { covGovs.push(this.value); });
    if (covMode === 'gov' && !covGovs.length) covGovs = [$('#profGov').val()];
    var radiusKm = Math.max(5, Math.min(300, parseInt($('#covRadiusKm').val(), 10) || 100));
    var lat = parseFloat($('#profLat').val());
    var lng = parseFloat($('#profLng').val());

    WD.updateBank(bank.id, function (b) {
      b.name = $.trim($('#profName').val());
      b.hospitalName = $.trim($('#profHospital').val());
      b.gov = $('#profGov').val();
      b.address = $.trim($('#profAddress').val());
      b.phone = $.trim($('#profPhone').val());
      b.phoneAlt = $.trim($('#profPhoneAlt').val());
      b.hours = $.trim($('#profHours').val());
      b.email = $.trim($('#profEmail').val()).toLowerCase();
      if (isFinite(lat)) b.lat = lat;
      if (isFinite(lng)) b.lng = lng;
      b.coverage = { mode: covMode, govs: covGovs, radiusKm: radiusKm };
    });
    refreshBank();
    renderHeader();
    renderRequests();
    renderStats();
    log('info', 'تحديث ملف بيانات البنك ونطاق الخدمة (' + WD.coverageLabel(bank) + ')');
    wdToast('تم حفظ بيانات البنك ونطاق الخدمة بنجاح');
  });

  /* ---------- Persistent Activity Audit Log ---------- */
  var ICONS = { add: 'bi-plus-lg', sub: 'bi-dash-lg', info: 'bi-info-lg' };
  function log(type, msg) {
    state.activity.unshift({ type: type, msg: msg, ts: Date.now() });
    state.activity = state.activity.slice(0, 25);
    saveActivity(state.activity);
    renderActivity();
  }
  function renderActivity() {
    if (!state.activity.length) {
      $('#activityList').html('<li class="text-muted justify-content-center py-3">لا يوجد نشاط مسجل بعد</li>');
      return;
    }
    $('#activityList').html(state.activity.map(function (a) {
      var dt = new Date(a.ts || a.at || Date.now());
      return '<li><span class="ic ' + a.type + '"><i class="bi ' + ICONS[a.type] + '"></i></span>' +
        '<div><div>' + WD.esc(a.msg) + '</div><small class="text-muted">' +
        dt.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' }) + '</small></div></li>';
    }).join(''));
  }

  /* ---------- Demo Reset & Live Sync ---------- */
  $('#resetDemo').on('click', function () {
    if (!confirm('سيتم استعادة كل الأرصدة والأسعار والحجوزات والطلبات التجريبية الأصلية. متابعة؟')) return;
    WD.reset();
    localStorage.removeItem(ACTIVITY_KEY);
    state.activity = [];
    refreshBank();
    snapshotNotifs();
    renderAll();
    log('info', 'تمت استعادة البيانات التجريبية');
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
    renderStats();
    renderNotifs();
    renderInventory();
    renderRequests();
    renderBookings();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
  });

  function renderAll() {
    renderKindPills($('#invKindPills'), 'dkind', state.kind);
    renderKindPills($('#tiersKindPills'), 'tkind', state.tiersKind);
    renderKindPills($('#rulesKindPills'), 'rkind', state.rulesKind);
    renderKindPills($('#pricesKindPills'), 'pkind', state.pricesKind);
    renderHeader();
    renderStats();
    renderNotifs();
    renderInventory();
    renderRequests();
    renderBookings();
    renderPricingAndTerms();
    renderProfile();
    renderActivity();
    if (window.WDDashAnalytics) WDDashAnalytics.refresh();
  }

  snapshotNotifs();
  if (window.WDDashAnalytics) WDDashAnalytics.init(bank.id, showSection);
  renderAll();
  var initHash = (location.hash || '').replace('#', '');
  showSection(SECTIONS.indexOf(initHash) !== -1 ? initHash : 'overview', false);
});
