/* =========================================================
   وصلة دم | Dashboard Overview Analytics, Dedicated Registered
   Patients Page & Detailed Reports Center
   - Uses Chart.js 4 + WDDataTable + WD.getBankAnalytics
   - Zero td.ltr layout bugs (all LTR tokens wrapped in <span class="ltr">)
   - Phone stacked cleanly below customer name across all tables
   - Full A4 Landscape print support (Chart resize + print-all-rows)
   ========================================================= */
(function (window, $) {
  'use strict';

  var STATUS_AR = { pending: 'قيد الانتظار', accepted: 'تم القبول', done: 'تم التسليم', cancelled: 'ملغي' };
  var RANGE_LABEL = { day: 'اليوم', week: 'آخر 7 أيام', month: 'آخر 30 يوم', year: 'آخر سنة', all: 'كل الفترات', custom: 'فترة مخصصة' };
  var PALETTE = ['#C62828', '#1976D2', '#0288D1', '#7B1FA2', '#E08A00', '#1B8A5A', '#5C6BC0'];

  var charts = { revOrders: null, byKind: null, byType: null, financials: null };
  var ovState = { range: 'month', from: '', to: '' };
  var patState = { range: 'year', from: '', to: '', type: 'all', chronic: 'all' };
  var repState = { range: 'month', from: '', to: '', kind: 'all', type: 'all', status: 'all', customerType: 'all', activeTab: 'financial' };

  var currentBankId = null;
  var onNavigateSection = null;
  var lastReportData = null;
  var lastPatientsList = [];

  var patientsDT = null;
  var repFinTxDT = null;
  var repLogDT = null;

  function fmtDate(ts) {
    if (!ts) return '—';
    var d = new Date(ts);
    return d.toLocaleDateString('ar-EG', { year: 'numeric', month: 'short', day: 'numeric' });
  }
  function fmtDateTime(ts) {
    if (!ts) return '—';
    var d = new Date(ts);
    return d.toLocaleDateString('ar-EG', { month: 'short', day: 'numeric' }) + ' · ' +
           d.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
  }

  function customerCellHtml(name, phone) {
    return '<div class="fw-800">' + WD.esc(name || '—') + '</div>' +
           (phone ? '<div class="small text-muted"><span class="ltr">' + WD.esc(phone) + '</span></div>' : '');
  }

  function chronicBadges(patient) {
    if (!patient || !patient.chronic || !patient.chronic.length) {
      return '<span class="text-muted small">لا يوجد</span>';
    }
    return patient.chronic.map(function (cid) {
      var lbl = (cid === 'other' && patient.chronicOther) ? patient.chronicOther : WD.chronicLabel(cid);
      return '<span class="wd-chip py-0 px-2 small">' + WD.esc(lbl) + '</span>';
    }).join(' ');
  }

  function destroyChart(key) {
    if (charts[key]) {
      try { charts[key].destroy(); } catch (e) {}
      charts[key] = null;
    }
  }

  function renderChart(key, canvasId, config) {
    if (typeof window.Chart === 'undefined') return;
    var el = document.getElementById(canvasId);
    if (!el) return;
    destroyChart(key);
    charts[key] = new window.Chart(el.getContext('2d'), config);
  }

  function updatePrintLetterhead(title, rangeText) {
    var bank = currentBankId ? WD.getBank(currentBankId) : null;
    if (bank) {
      $('#printBankName').text(bank.name);
      $('#printBankMeta').text(bank.gov + ' — ' + bank.address + ' · ت: ' + bank.phone);
    }
    $('#printRepTitle').text(title);
    $('#printRepMeta').text((rangeText ? 'الفترة: ' + rangeText + ' · ' : '') + 'تاريخ الطباعة: ' + fmtDateTime(Date.now()));
  }

  /* =========================================================
     1. HOME OVERVIEW (Net Revenue KPIs + Stock Alert + 4 Charts + Top 10)
     ========================================================= */
  function renderStockoutAlert() {
    var bank = currentBankId ? WD.getBank(currentBankId) : null;
    var $alert = $('#ovStockAlert');
    if (!bank) { $alert.addClass('d-none'); return; }

    var zeroBlood = [], lowBlood = [];
    WD.TYPES.forEach(function (t) {
      var q = WD.stockOf(bank, 'blood', t);
      if (q === 0) zeroBlood.push(t);
      else if (q <= 2) lowBlood.push(t + ' (' + q + ')');
    });

    if (!zeroBlood.length && !lowBlood.length) {
      $alert.addClass('d-none').empty();
      return;
    }

    var parts = [];
    if (zeroBlood.length) parts.push('فصائل دم نافدة تماماً: <b class="text-wd"><span class="ltr">' + zeroBlood.join(' , ') + '</span></b>');
    if (lowBlood.length) parts.push('فصائل حرجة (≤ 2 كيس): <b><span class="ltr">' + lowBlood.join(' , ') + '</span></b>');

    $alert.removeClass('d-none').html(
      '<div class="wd-stock-alert">' +
        '<div class="d-flex align-items-center gap-2 small">' +
          '<i class="bi bi-exclamation-triangle-fill text-wd fs-5"></i>' +
          '<div>' + parts.join(' · ') + '</div>' +
        '</div>' +
        '<a href="inventory.html" class="btn btn-sm btn-wd"><i class="bi bi-box-seam ms-1"></i> تحديث الرصيد</a>' +
      '</div>'
    );
  }

  function renderOverview() {
    if (!currentBankId) return;
    renderStockoutAlert();

    var data = WD.getBankAnalytics(currentBankId, ovState);
    var k = data.kpis, f = data.financials;

    var rangeTxt = ovState.range === 'custom'
      ? ('من ' + (ovState.from || 'البداية') + ' إلى ' + (ovState.to || 'الآن'))
      : (RANGE_LABEL[ovState.range] || '');
    $('#ovRangeLabel').text('الفترة: ' + rangeTxt);

    // Lead with Net Collected Revenue, show expected pipeline clearly underneath
    $('#ovRevCollected').text(f.collected.toLocaleString('ar-EG'));
    $('#ovRevExpectedSub').text('قيد التحصيل (متوقع): ' + f.expected.toLocaleString('ar-EG') + ' ج.م');
    $('#ovTotalBags').text(k.totalBags.toLocaleString('ar-EG'));
    $('#ovDeliveredBagsSub').text('تم تسليم: ' + k.deliveredBags + ' وحدة');
    $('#ovTotalOrders').text(k.totalOrders.toLocaleString('ar-EG'));
    $('#ovCompletionSub').text('نسبة التسليم: ' + k.completionRate + '% (' + k.doneOrders + ' مكتمل)');
    $('#ovRegCount').text(k.registeredPatientsCount.toLocaleString('ar-EG'));
    $('#ovDonorsSub').text('متبرعون تعويضيون: ' + k.totalDonors + ' متبرع');

    // Financial mini-cards
    $('#ovFinCards').html(
      '<div class="col-4"><div class="wd-fin-mini"><small>محصّل (تم التسليم)</small><b class="text-success">' + f.collected.toLocaleString('ar-EG') + ' ج.م</b></div></div>' +
      '<div class="col-4"><div class="wd-fin-mini"><small>متوقع (جاري/انتظار)</small><b class="text-primary">' + f.expected.toLocaleString('ar-EG') + ' ج.م</b></div></div>' +
      '<div class="col-4"><div class="wd-fin-mini"><small>ملغي</small><b class="text-muted">' + f.cancelled.toLocaleString('ar-EG') + ' ج.م</b></div></div>'
    );

    if (typeof window.Chart !== 'undefined') {
      window.Chart.defaults.font.family = "'Cairo', 'Tajawal', system-ui, sans-serif";
    }

    // Chart 1: Revenue & Orders over time
    var labels1 = data.series.length ? data.series.map(function (s) { return s.label; }) : ['لا توجد بيانات'];
    var revSeries = data.series.length ? data.series.map(function (s) { return s.revenue; }) : [0];
    var ordSeries = data.series.length ? data.series.map(function (s) { return s.orders; }) : [0];
    renderChart('revOrders', 'chartRevOrders', {
      type: 'bar',
      data: {
        labels: labels1,
        datasets: [
          { label: 'الإيرادات (ج.م)', data: revSeries, backgroundColor: 'rgba(198, 40, 40, 0.78)', borderRadius: 8, yAxisID: 'y' },
          { label: 'عدد الطلبات', data: ordSeries, type: 'line', borderColor: '#1976D2', backgroundColor: 'rgba(25, 118, 210, 0.14)', borderWidth: 3, tension: 0.35, pointRadius: 4, yAxisID: 'y1' }
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'top' } },
        scales: {
          y: { beginAtZero: true, position: 'right', title: { display: true, text: 'ج.م' } },
          y1: { beginAtZero: true, position: 'left', grid: { drawOnChartArea: false }, ticks: { stepSize: 1 }, title: { display: true, text: 'طلبات' } }
        }
      }
    });

    // Chart 2: By Product (Doughnut)
    var activeKinds = data.byKind.filter(function (x) { return x.bags > 0; });
    renderChart('byKind', 'chartByKind', {
      type: 'doughnut',
      data: {
        labels: activeKinds.length ? activeKinds.map(function (x) { return WD.kindShort(x.kind); }) : ['لا توجد مسحوبات'],
        datasets: [{
          data: activeKinds.length ? activeKinds.map(function (x) { return x.bags; }) : [1],
          backgroundColor: activeKinds.length ? activeKinds.map(function (_, i) { return PALETTE[i % PALETTE.length]; }) : ['#E5E7EB'],
          borderWidth: 2, borderColor: '#fff'
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false, cutout: '62%',
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
      }
    });

    // Chart 3: By Blood Type (Bar)
    renderChart('byType', 'chartByType', {
      type: 'bar',
      data: {
        labels: data.byType.map(function (x) { return x.type; }),
        datasets: [{
          label: 'الوحدات المسحوبة',
          data: data.byType.map(function (x) { return x.bags; }),
          backgroundColor: data.byType.map(function (x) { return x.type.indexOf('-') !== -1 ? '#8E1B1B' : '#E53935'; }),
          borderRadius: 8
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });

    // Chart 4: Payment Methods (Horizontal Bar)
    renderChart('financials', 'chartFinancials', {
      type: 'bar',
      data: {
        labels: ['دفع كامل بدون متبرعين', 'رسوم مخفضة + متبرعين'],
        datasets: [{
          label: 'الإيراد (ج.م)',
          data: [f.noDonor, f.withDonor],
          backgroundColor: ['#C62828', '#1B8A5A'],
          borderRadius: 10
        }]
      },
      options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { beginAtZero: true } }
      }
    });

    // Top 10 Registered Users (8 properly aligned columns, phone stacked below name)
    var top10 = data.topRegistered;
    $('#top10Badge').text(top10.length + ' مستخدم مسجل');
    if (!top10.length) {
      $('#topRegisteredBody').html('<tr><td colspan="8" class="text-center text-muted py-4"><i class="bi bi-people fs-3 d-block mb-1 opacity-50"></i>لا يوجد مستخدمون مسجلون قاموا بالسحب خلال هذه الفترة</td></tr>');
    } else {
      $('#topRegisteredBody').html(top10.map(function (rec, idx) {
        var p = rec.patient;
        var rCls = idx === 0 ? 'r1' : (idx === 1 ? 'r2' : (idx === 2 ? 'r3' : ''));
        return '<tr>' +
          '<td><span class="wd-rank-badge ' + rCls + '">' + (idx + 1) + '</span></td>' +
          '<td>' + customerCellHtml(p.name, p.phone) + '</td>' +
          '<td>' + (p.bloodType ? '<span class="wd-chip red py-0 px-2"><span class="ltr">' + WD.esc(p.bloodType) + '</span></span>' : '<span class="text-muted">—</span>') + '</td>' +
          '<td><div class="d-flex flex-wrap gap-1">' + chronicBadges(p) + '</div></td>' +
          '<td><span class="fw-800">' + rec.orders + '</span> طلب</td>' +
          '<td><span class="fw-900 text-wd fs-6">' + rec.bags + '</span> وحدة</td>' +
          '<td><span class="fw-800 text-success">' + rec.totalSpent.toLocaleString('ar-EG') + ' ج.م</span></td>' +
          '<td><small class="text-muted">' + fmtDate(rec.lastAt) + '</small></td>' +
        '</tr>';
      }).join(''));
    }
  }

  /* =========================================================
     2. DEDICATED REGISTERED PATIENTS PAGE (#sec-patients + WDDataTable)
     ========================================================= */
  function initPatientsDT() {
    patientsDT = WDDataTable.create({
      container: '#patientsDT',
      searchPlaceholder: 'بحث باسم المريض أو الموبايل أو المرض المزمن...',
      defaultSort: { key: 'bags', dir: 'desc' },
      pageSize: 10,
      emptyText: 'لا يوجد عملاء مسجلون مطابقون للفلتر الحالي',
      searchMatch: function (rec, q) {
        var p = rec.patient;
        var ch = (p.chronic || []).map(function (c) { return WD.chronicLabel(c); }).join(' ');
        return (p.name || '').toLowerCase().indexOf(q) !== -1 ||
               (p.phone || '').indexOf(q) !== -1 ||
               (p.bloodType || '').toLowerCase().indexOf(q) !== -1 ||
               ch.toLowerCase().indexOf(q) !== -1;
      },
      columns: [
        {
          key: 'rank',
          label: '#',
          render: function (_, idx) {
            var rCls = idx === 0 ? 'r1' : (idx === 1 ? 'r2' : (idx === 2 ? 'r3' : ''));
            return '<span class="wd-rank-badge ' + rCls + '">' + (idx + 1) + '</span>';
          }
        },
        {
          key: 'name',
          label: 'المريض المسجل',
          sortable: true,
          sortValue: function (rec) { return rec.patient.name || ''; },
          render: function (rec) { return customerCellHtml(rec.patient.name, rec.patient.phone); }
        },
        {
          key: 'bloodType',
          label: 'الفصيلة',
          sortable: true,
          sortValue: function (rec) { return rec.patient.bloodType || ''; },
          render: function (rec) {
            var bt = rec.patient.bloodType;
            return bt
              ? '<span class="wd-chip red py-0 px-2"><span class="ltr">' + WD.esc(bt) + '</span></span>'
              : '<span class="text-muted">—</span>';
          }
        },
        {
          key: 'chronic',
          label: 'الأمراض المزمنة',
          render: function (rec) { return '<div class="d-flex flex-wrap gap-1">' + chronicBadges(rec.patient) + '</div>'; }
        },
        {
          key: 'kinds',
          label: 'المشتقات المسحوبة',
          render: function (rec) {
            var keys = Object.keys(rec.kinds || {});
            if (!keys.length) return '—';
            return keys.map(function (k) {
              return '<span class="wd-chip py-0 px-2 small">' + WD.esc(WD.kindShort(k)) + ' ×' + rec.kinds[k] + '</span>';
            }).join(' ');
          }
        },
        {
          key: 'orders',
          label: 'الطلبات',
          sortable: true,
          sortValue: function (rec) { return rec.orders || 0; },
          render: function (rec) { return '<b>' + rec.orders + '</b>'; }
        },
        {
          key: 'bags',
          label: 'الوحدات',
          sortable: true,
          sortValue: function (rec) { return rec.bags || 0; },
          render: function (rec) { return '<span class="fw-900 text-wd">' + rec.bags + '</span>'; }
        },
        {
          key: 'totalSpent',
          label: 'المدفوعات (ج.م)',
          sortable: true,
          sortValue: function (rec) { return rec.totalSpent || 0; },
          render: function (rec) { return '<span class="fw-800 text-success">' + rec.totalSpent.toLocaleString('ar-EG') + '</span>'; }
        },
        {
          key: 'donors',
          label: 'المتبرعون',
          sortable: true,
          sortValue: function (rec) { return rec.donors || 0; },
          render: function (rec) { return String(rec.donors || 0); }
        },
        {
          key: 'lastAt',
          label: 'آخر طلب',
          sortable: true,
          sortValue: function (rec) { return rec.lastAt || 0; },
          render: function (rec) { return '<small class="text-muted">' + fmtDate(rec.lastAt) + '</small>'; }
        }
      ]
    });
  }

  function renderPatients() {
    if (!currentBankId) return;
    if (!patientsDT) initPatientsDT();

    var data = WD.getBankAnalytics(currentBankId, { range: patState.range, from: patState.from, to: patState.to });
    var list = data.allRegistered.filter(function (rec) {
      var p = rec.patient;
      if (patState.type !== 'all' && p.bloodType !== patState.type) return false;
      if (patState.chronic === 'any_chronic' && (!p.chronic || !p.chronic.length)) return false;
      if (patState.chronic !== 'all' && patState.chronic !== 'any_chronic') {
        if (!p.chronic || p.chronic.indexOf(patState.chronic) === -1) return false;
      }
      return true;
    });
    lastPatientsList = list;

    var chronicCount = list.filter(function (r) { return r.patient.chronic && r.patient.chronic.length; }).length;
    var totalUnits = list.reduce(function (s, r) { return s + r.bags; }, 0);
    var totalPaid = list.reduce(function (s, r) { return s + r.totalSpent; }, 0);

    $('#patKpisRow').html(
      '<div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic"><i class="bi bi-people-fill"></i></div><div><div class="v">' + list.length + '</div><div class="l">عملاء مسجلون متعاملون</div></div></div></div>' +
      '<div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#FFF4E0;color:#E08A00"><i class="bi bi-heart-pulse-fill"></i></div><div><div class="v">' + chronicCount + '</div><div class="l">مرضى حالات مزمنة</div></div></div></div>' +
      '<div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-droplet-fill"></i></div><div><div class="v">' + totalUnits + '</div><div class="l">إجمالي الوحدات المسحوبة</div></div></div></div>' +
      '<div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#E7F6EE;color:#1B8A5A"><i class="bi bi-cash-coin"></i></div><div><div class="v">' + totalPaid.toLocaleString('ar-EG') + '</div><div class="l">إجمالي المدفوعات (ج.م)</div></div></div></div>'
    );

    patientsDT.setData(list);
  }

  /* =========================================================
     3. DETAILED REPORTS CENTER (#sec-reports + WDDataTables)
     ========================================================= */
  function initReportsDTs() {
    repFinTxDT = WDDataTable.create({
      container: '#repFinTxDT',
      searchPlaceholder: 'بحث بالكود أو اسم العميل أو الموبايل...',
      defaultSort: { key: 'createdAt', dir: 'desc' },
      pageSize: 10,
      emptyText: 'لا توجد معاملات مالية مطابقة للفلتر الحالي',
      searchMatch: function (b, q) {
        return (b.code || '').toLowerCase().indexOf(q) !== -1 ||
               (b.patient || '').toLowerCase().indexOf(q) !== -1 ||
               (b.phone || '').indexOf(q) !== -1;
      },
      columns: [
        {
          key: 'code',
          label: 'الكود',
          sortable: true,
          sortValue: function (b) { return b.code || ''; },
          render: function (b) { return '<span class="ltr fw-bold small">' + WD.esc(b.code) + '</span>'; }
        },
        {
          key: 'createdAt',
          label: 'التاريخ',
          sortable: true,
          sortValue: function (b) { return b.createdAt || 0; },
          render: function (b) { return '<small>' + fmtDateTime(b.createdAt) + '</small>'; }
        },
        {
          key: 'patient',
          label: 'العميل',
          sortable: true,
          sortValue: function (b) { return b.patient || ''; },
          render: function (b) { return customerCellHtml(b.patient, b.phone); }
        },
        {
          key: 'items',
          label: 'المشتقات',
          render: function (b) {
            var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
            return '<span class="small">' + WD.esc(WD.itemsText(items)) + '</span>';
          }
        },
        {
          key: 'method',
          label: 'طريقة السداد / المتبرعون',
          render: function (b) {
            return '<span class="small">' + WD.esc(b.tierTitle || '—') + (b.donorsRequired ? ' (' + b.donorsRequired + ' متبرع)' : '') + '</span>';
          }
        },
        {
          key: 'total',
          label: 'المبلغ (ج.م)',
          sortable: true,
          sortValue: function (b) { return parseInt(b.total, 10) || 0; },
          render: function (b) { return '<span class="fw-800 text-wd">' + (b.total || 0).toLocaleString('ar-EG') + '</span>'; }
        },
        {
          key: 'status',
          label: 'الحالة',
          sortable: true,
          sortValue: function (b) { return b.status || ''; },
          render: function (b) { return '<span class="wd-status ' + b.status + '">' + WD.esc(STATUS_AR[b.status] || b.status) + '</span>'; }
        }
      ]
    });

    repLogDT = WDDataTable.create({
      container: '#repLogDT',
      searchPlaceholder: 'بحث بالاسم أو الكود أو الموبايل أو المشتق...',
      defaultSort: { key: 'createdAt', dir: 'desc' },
      pageSize: 10,
      emptyText: 'لا توجد عمليات مطابقة للفلتر الحالي',
      searchMatch: function (b, q) {
        var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
        return (b.code || '').toLowerCase().indexOf(q) !== -1 ||
               (b.patient || '').toLowerCase().indexOf(q) !== -1 ||
               (b.phone || '').indexOf(q) !== -1 ||
               WD.itemsText(items).toLowerCase().indexOf(q) !== -1;
      },
      columns: [
        {
          key: 'code',
          label: 'الكود',
          sortable: true,
          sortValue: function (b) { return b.code || ''; },
          render: function (b) { return '<span class="ltr fw-bold small">' + WD.esc(b.code) + '</span>'; }
        },
        {
          key: 'createdAt',
          label: 'التاريخ',
          sortable: true,
          sortValue: function (b) { return b.createdAt || 0; },
          render: function (b) { return '<small>' + fmtDateTime(b.createdAt) + '</small>'; }
        },
        {
          key: 'patient',
          label: 'العميل',
          sortable: true,
          sortValue: function (b) { return b.patient || ''; },
          render: function (b) { return customerCellHtml(b.patient, b.phone); }
        },
        {
          key: 'source',
          label: 'المصدر',
          sortable: true,
          sortValue: function (b) { return b.source || 'direct'; },
          render: function (b) {
            var src = b.source === 'request' ? 'طلب موحّد' : 'حجز مباشر';
            return '<span class="wd-chip py-0 px-2 small">' + src + '</span>';
          }
        },
        {
          key: 'items',
          label: 'المشتقات',
          render: function (b) {
            var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
            return '<span class="small">' + WD.esc(WD.itemsText(items)) + '</span>';
          }
        },
        {
          key: 'bags',
          label: 'الوحدات',
          sortable: true,
          sortValue: function (b) { return parseInt(b.bags, 10) || 0; },
          render: function (b) { return '<b>' + (b.bags || 0) + '</b>'; }
        },
        {
          key: 'total',
          label: 'الإجمالي (ج.م)',
          sortable: true,
          sortValue: function (b) { return parseInt(b.total, 10) || 0; },
          render: function (b) { return '<span class="fw-800 text-wd">' + (b.total || 0).toLocaleString('ar-EG') + '</span>'; }
        },
        {
          key: 'donors',
          label: 'المتبرعون',
          sortable: true,
          sortValue: function (b) { return parseInt(b.donorsRequired, 10) || 0; },
          render: function (b) { return String(b.donorsRequired || 0); }
        },
        {
          key: 'status',
          label: 'الحالة',
          sortable: true,
          sortValue: function (b) { return b.status || ''; },
          render: function (b) { return '<span class="wd-status ' + b.status + '">' + WD.esc(STATUS_AR[b.status] || b.status) + '</span>'; }
        }
      ]
    });
  }

  function renderReports() {
    if (!currentBankId) return;
    if (!repFinTxDT || !repLogDT) initReportsDTs();

    var data = WD.getBankAnalytics(currentBankId, repState);
    lastReportData = data;
    var f = data.financials;

    var rTxt = repState.range === 'custom'
      ? ('من ' + (repState.from || '—') + ' إلى ' + (repState.to || '—'))
      : (RANGE_LABEL[repState.range] || '');
    updatePrintLetterhead('التقرير المفصل لبنك الدم', rTxt);

    // Tab 1: Financial Report
    $('#repFinSummary').html(
      '<div class="col-6 col-md-3"><div class="wd-stat"><div class="ic" style="background:#E7F6EE;color:#1B8A5A"><i class="bi bi-check-circle-fill"></i></div><div><div class="v">' + f.collected.toLocaleString('ar-EG') + '</div><div class="l">إيراد محصّل (ج.م)</div></div></div></div>' +
      '<div class="col-6 col-md-3"><div class="wd-stat"><div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-hourglass-split"></i></div><div><div class="v">' + f.expected.toLocaleString('ar-EG') + '</div><div class="l">إيراد متوقع (ج.م)</div></div></div></div>' +
      '<div class="col-6 col-md-3"><div class="wd-stat"><div class="ic"><i class="bi bi-cash"></i></div><div><div class="v">' + f.noDonor.toLocaleString('ar-EG') + '</div><div class="l">دفع بدون متبرعين</div></div></div></div>' +
      '<div class="col-6 col-md-3"><div class="wd-stat"><div class="ic" style="background:#FFF4E0;color:#E08A00"><i class="bi bi-people"></i></div><div><div class="v">' + f.withDonor.toLocaleString('ar-EG') + '</div><div class="l">رسوم مخفضة + متبرعين</div></div></div></div>'
    );

    var grandRev = Math.max(1, f.totalActive);
    $('#repFinByKindBody').html(data.byKind.map(function (row) {
      var pct = Math.round((row.revenue / grandRev) * 100);
      return '<tr>' +
        '<td class="fw-800">' + WD.esc(WD.kindLabel(row.kind)) + '</td>' +
        '<td>' + row.orders + '</td>' +
        '<td>' + row.bags + '</td>' +
        '<td class="fw-800 text-wd">' + row.revenue.toLocaleString('ar-EG') + ' ج.م</td>' +
        '<td><div class="d-flex align-items-center gap-2"><div class="wd-level mt-0 flex-grow-1" style="min-width:70px"><span class="lvl-high" style="width:' + pct + '%"></span></div><small class="fw-bold">' + pct + '%</small></div></td>' +
      '</tr>';
    }).join(''));

    repFinTxDT.setData(data.bookings);

    // Tab 2: Products & Blood Types
    $('#repProductsBody').html(data.byKind.map(function (row) {
      return '<tr>' +
        '<td class="fw-800">' + WD.esc(WD.kindLabel(row.kind)) + '</td>' +
        '<td><span class="fw-bold">' + row.stock + '</span></td>' +
        '<td class="fw-800 text-wd">' + row.bags + '</td>' +
        '<td>' + row.orders + '</td>' +
        '<td class="fw-bold text-success">' + row.revenue.toLocaleString('ar-EG') + ' ج.م</td>' +
      '</tr>';
    }).join(''));

    $('#repTypesBody').html(data.byType.map(function (row) {
      return '<tr>' +
        '<td><span class="wd-inv-type" style="width:36px;height:36px;font-size:.9rem">' + row.type + '</span></td>' +
        '<td>' + row.orders + '</td>' +
        '<td class="fw-800 text-wd">' + row.bags + '</td>' +
        '<td class="fw-bold text-success">' + row.revenue.toLocaleString('ar-EG') + ' ج.م</td>' +
      '</tr>';
    }).join(''));

    // Tab 3: Full Operations Log
    repLogDT.setData(data.bookings);
  }

  /* ---------- Export CSV (UTF-8 BOM for Arabic Excel) ---------- */
  function csvCell(v) {
    var s = String(v == null ? '' : v).replace(/"/g, '""');
    return '"' + s + '"';
  }
  function downloadCsv(filename, rows) {
    var csv = '\uFEFF' + rows.map(function (r) { return r.map(csvCell).join(','); }).join('\r\n');
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    wdToast('تم تصدير الملف بصيغة Excel (CSV) بنجاح');
  }

  function exportPatientsCsv() {
    var list = patientsDT ? patientsDT.getFilteredRows() : lastPatientsList;
    var rows = [['الترتيب', 'الاسم', 'الموبايل', 'الفصيلة', 'الأمراض المزمنة', 'عدد الطلبات', 'الوحدات', 'المدفوعات (ج.م)', 'المتبرعون', 'آخر طلب']];
    list.forEach(function (rec, idx) {
      var p = rec.patient;
      var ch = (p.chronic || []).map(function (c) { return WD.chronicLabel(c); }).join(' / ');
      rows.push([idx + 1, p.name, p.phone, p.bloodType || '', ch || 'لا يوجد', rec.orders, rec.bags, rec.totalSpent, rec.donors, fmtDate(rec.lastAt)]);
    });
    downloadCsv('waslet-dam-patients-' + new Date().toISOString().slice(0, 10) + '.csv', rows);
  }

  function exportCurrentReportCsv() {
    if (!lastReportData) return;
    var rows = [];
    var tab = repState.activeTab;

    if (tab === 'products') {
      rows.push(['أولاً: حركة المشتقات الدموية', '', '', '', '']);
      rows.push(['المشتق', 'الرصيد الحالي', 'الوحدات المسحوبة', 'عدد الطلبات', 'الإيراد (ج.م)']);
      lastReportData.byKind.forEach(function (r) {
        rows.push([WD.kindLabel(r.kind), r.stock, r.bags, r.orders, r.revenue]);
      });
      rows.push(['', '', '', '', '']);
      rows.push(['ثانياً: حركة الفصائل الثمانية', '', '', '', '']);
      rows.push(['الفصيلة', 'عدد الطلبات', 'الوحدات المسحوبة', 'الإيراد (ج.م)', '']);
      lastReportData.byType.forEach(function (r) {
        rows.push([r.type, r.orders, r.bags, r.revenue, '']);
      });
    } else {
      var srcRows = (tab === 'log' && repLogDT) ? repLogDT.getFilteredRows()
                  : ((tab === 'financial' && repFinTxDT) ? repFinTxDT.getFilteredRows() : lastReportData.bookings);
      rows.push(['الكود', 'التاريخ', 'العميل', 'الموبايل', 'المصدر', 'المشتقات', 'الوحدات', 'الإجمالي (ج.م)', 'المتبرعون', 'الحالة']);
      srcRows.forEach(function (b) {
        var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
        rows.push([b.code, fmtDateTime(b.createdAt), b.patient, b.phone, b.source === 'request' ? 'طلب موحّد' : 'حجز مباشر', WD.itemsText(items), b.bags || 0, b.total || 0, b.donorsRequired || 0, STATUS_AR[b.status] || b.status]);
      });
    }

    downloadCsv('waslet-dam-report-' + tab + '-' + new Date().toISOString().slice(0, 10) + '.csv', rows);
  }

  /* ---------- Init & Per-Page Event Binding ---------- */
  function init(bankId, activePage) {
    currentBankId = bankId;
    var page = activePage || document.body.getAttribute('data-page') || 'overview';

    if (page === 'overview') {
      $('#ovRangePills').on('click', '.js-ov-range', function () {
        $('#ovRangePills .js-ov-range').removeClass('active');
        $(this).addClass('active');
        ovState.range = $(this).data('range');
        ovState.from = '';
        ovState.to = '';
        $('#ovFrom, #ovTo').val('');
        renderOverview();
      });

      $('#ovFrom, #ovTo').on('change', function () {
        ovState.from = $('#ovFrom').val();
        ovState.to = $('#ovTo').val();
        if (ovState.from || ovState.to) {
          ovState.range = 'custom';
          $('#ovRangePills .js-ov-range').removeClass('active');
        }
        renderOverview();
      });

      window.addEventListener('beforeprint', function () {
        Object.keys(charts).forEach(function (k) {
          if (charts[k] && typeof charts[k].resize === 'function') {
            try { charts[k].resize(); } catch (e) {}
          }
        });
      });

      renderOverview();
      return;
    }

    if (page === 'patients') {
      if ($('#patType option').length <= 1) {
        WD.TYPES.forEach(function (t) { $('#patType').append($('<option>').val(t).text('\u200E' + t + '\u200E')); });
      }
      if ($('#patChronic option').length <= 2) {
        WD.CHRONIC.forEach(function (c) { $('#patChronic').append($('<option>').val(c.id).text(c.label)); });
      }

      $('#patRangePills').on('click', '.js-pat-range', function () {
        $('#patRangePills .js-pat-range').removeClass('active');
        $(this).addClass('active');
        patState.range = $(this).data('range');
        patState.from = '';
        patState.to = '';
        $('#patFrom, #patTo').val('');
        renderPatients();
      });
      $('#patFrom, #patTo').on('change', function () {
        patState.from = $('#patFrom').val();
        patState.to = $('#patTo').val();
        if (patState.from || patState.to) {
          patState.range = 'custom';
          $('#patRangePills .js-pat-range').removeClass('active');
        }
        renderPatients();
      });
      $('#patType').on('change', function () { patState.type = this.value; renderPatients(); });
      $('#patChronic').on('change', function () { patState.chronic = this.value; renderPatients(); });
      $('#patExportCsvBtn').on('click', exportPatientsCsv);
      $('#patPrintBtn').on('click', function () {
        var rTxt = patState.range === 'custom'
          ? ('من ' + (patState.from || 'البداية') + ' إلى ' + (patState.to || 'الآن'))
          : (RANGE_LABEL[patState.range] || '');
        updatePrintLetterhead('سجل العملاء المسجلين والأمراض المزمنة', rTxt);
        window.print();
      });

      renderPatients();
      return;
    }

    if (page === 'reports') {
      if ($('#repKind option').length <= 1) {
        WD.PRODUCTS.forEach(function (p) { $('#repKind').append($('<option>').val(p.id).text(p.label)); });
      }
      if ($('#repType option').length <= 1) {
        WD.TYPES.forEach(function (t) { $('#repType').append($('<option>').val(t).text('\u200E' + t + '\u200E')); });
      }

      $('#repRange').on('change', function () {
        repState.range = this.value;
        if (repState.range !== 'custom') { repState.from = ''; repState.to = ''; $('#repFrom, #repTo').val(''); }
        renderReports();
      });
      $('#repFrom, #repTo').on('change', function () {
        repState.from = $('#repFrom').val();
        repState.to = $('#repTo').val();
        if (repState.from || repState.to) { repState.range = 'custom'; $('#repRange').val('custom'); }
        renderReports();
      });
      $('#repKind').on('change', function () { repState.kind = this.value; renderReports(); });
      $('#repType').on('change', function () { repState.type = this.value; renderReports(); });
      $('#repStatus').on('change', function () { repState.status = this.value; renderReports(); });
      $('#repCustomer').on('change', function () { repState.customerType = this.value; renderReports(); });
      $('#reportSubTabs').on('shown.bs.tab', 'button[data-rep]', function () {
        repState.activeTab = $(this).data('rep');
      });

      $('#repExportCsvBtn').on('click', exportCurrentReportCsv);
      $('#repPrintBtn').on('click', function () {
        var tabTitles = { financial: 'التقرير المالي التفصيلي', products: 'تقرير حركة المشتقات والفصائل', log: 'سجل العمليات الشامل' };
        var rTxt = repState.range === 'custom' ? ('من ' + (repState.from || '—') + ' إلى ' + (repState.to || '—')) : (RANGE_LABEL[repState.range] || '');
        updatePrintLetterhead(tabTitles[repState.activeTab] || 'التقرير المفصل', rTxt);
        window.print();
      });

      renderReports();
    }
  }

  function refreshActive() {
    var page = document.body.getAttribute('data-page') || 'overview';
    if (page === 'overview') renderOverview();
    else if (page === 'patients') renderPatients();
    else if (page === 'reports') renderReports();
  }

  window.WDDashAnalytics = {
    init: init,
    renderOverview: renderOverview,
    renderPatients: renderPatients,
    renderReports: renderReports,
    refresh: refreshActive
  };

  $(function () {
    var page = document.body.getAttribute('data-page');
    if (['overview', 'patients', 'reports'].indexOf(page) === -1) return;
    var bank = window.WDBankShell ? WDBankShell.getBank() : WD.currentBank();
    if (!bank) return;
    init(bank.id, page);
    if (window.WDBankShell) {
      WDBankShell.onRefresh(refreshActive);
    }
  });
})(window, jQuery);
