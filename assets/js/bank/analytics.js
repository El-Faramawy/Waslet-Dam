/* =========================================================
   وصلة دم | Dashboard Overview Analytics, Charts & Detailed Reports
   Uses Chart.js 4 + WD.getBankAnalytics(bankId, opts)
   ========================================================= */
(function (window, $) {
  'use strict';

  var STATUS_AR = { pending: 'قيد الانتظار', accepted: 'تم القبول', done: 'تم التسليم', cancelled: 'ملغي' };
  var RANGE_LABEL = { day: 'اليوم', week: 'آخر 7 أيام', month: 'آخر 30 يوم', year: 'آخر سنة', all: 'كل الفترات', custom: 'فترة مخصصة' };
  var PALETTE = ['#C62828', '#1976D2', '#0288D1', '#7B1FA2', '#E08A00', '#1B8A5A', '#5C6BC0'];

  var charts = { revOrders: null, byKind: null, byType: null, financials: null };
  var ovState = { range: 'month', from: '', to: '' };
  var repState = { range: 'month', from: '', to: '', kind: 'all', type: 'all', status: 'all', customerType: 'all', search: '', activeTab: 'financial' };
  var currentBankId = null;
  var onNavigateSection = null;
  var lastReportData = null;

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

  function chronicBadges(patient) {
    if (!patient || !patient.chronic || !patient.chronic.length) {
      return '<span class="text-muted small">لا يوجد</span>';
    }
    return patient.chronic.map(function (cid) {
      var lbl = (cid === 'other' && patient.chronicOther) ? patient.chronicOther : WD.chronicLabel(cid);
      return '<span class="wd-chip py-0 px-2 small">' + WD.esc(lbl) + '</span>';
    }).join(' ');
  }

  /* =========================================================
     HOME OVERVIEW (KPIs + 4 Charts + Financials + Top 10)
     ========================================================= */
  function renderOverview() {
    if (!currentBankId) return;
    var data = WD.getBankAnalytics(currentBankId, ovState);
    var k = data.kpis, f = data.financials;

    var rangeTxt = ovState.range === 'custom'
      ? ('من ' + (ovState.from || 'البداية') + ' إلى ' + (ovState.to || 'الآن'))
      : (RANGE_LABEL[ovState.range] || '');
    $('#ovRangeLabel').text('الفترة: ' + rangeTxt);

    $('#ovRevTotal').text(f.totalActive.toLocaleString('ar-EG'));
    $('#ovRevCollectedSub').text('محصّل فعلياً: ' + f.collected.toLocaleString('ar-EG') + ' ج.م');
    $('#ovTotalBags').text(k.totalBags.toLocaleString('ar-EG'));
    $('#ovDeliveredBagsSub').text('تم تسليم: ' + k.deliveredBags + ' وحدة');
    $('#ovTotalOrders').text(k.totalOrders.toLocaleString('ar-EG'));
    $('#ovCompletionSub').text('نسبة التسليم: ' + k.completionRate + '%');
    $('#ovRegCount').text(k.registeredPatientsCount.toLocaleString('ar-EG'));
    $('#ovAvgOrderSub').text('متوسط الطلب: ' + k.avgOrderValue.toLocaleString('ar-EG') + ' ج.م');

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

    // Top 10 Registered Users
    var top10 = data.topRegistered;
    $('#top10Badge').text(top10.length + ' مستخدم مسجل');
    if (!top10.length) {
      $('#topRegisteredBody').html('<tr><td colspan="7" class="text-center text-muted py-4"><i class="bi bi-people fs-3 d-block mb-1 opacity-50"></i>لا يوجد مستخدمون مسجلون قاموا بالسحب خلال هذه الفترة</td></tr>');
    } else {
      $('#topRegisteredBody').html(top10.map(function (rec, idx) {
        var p = rec.patient;
        var rCls = idx === 0 ? 'r1' : (idx === 1 ? 'r2' : (idx === 2 ? 'r3' : ''));
        return '<tr>' +
          '<td><span class="wd-rank-badge ' + rCls + '">' + (idx + 1) + '</span></td>' +
          '<td><div class="fw-800">' + WD.esc(p.name) + '</div><small class="text-muted ltr">' + WD.esc(p.phone) + '</small></td>' +
          '<td><div class="d-flex flex-wrap align-items-center gap-1">' +
            (p.bloodType ? '<span class="wd-chip red py-0 px-2 ltr">' + WD.esc(p.bloodType) + '</span>' : '') +
            chronicBadges(p) +
          '</div></td>' +
          '<td><span class="fw-800">' + rec.orders + '</span> طلب</td>' +
          '<td><span class="fw-900 text-wd fs-6">' + rec.bags + '</span> وحدة</td>' +
          '<td><span class="fw-800 text-success">' + rec.totalSpent.toLocaleString('ar-EG') + ' ج.م</span></td>' +
          '<td><small class="text-muted">' + fmtDate(rec.lastAt) + '</small></td>' +
        '</tr>';
      }).join(''));
    }
  }

  /* =========================================================
     DETAILED REPORTS (#sec-reports)
     ========================================================= */
  function renderReports() {
    if (!currentBankId) return;
    var bank = WD.getBank(currentBankId);
    var data = WD.getBankAnalytics(currentBankId, repState);
    lastReportData = data;
    var f = data.financials, k = data.kpis;

    // Printable header
    $('#printRepTitle').text('التقرير المفصل — ' + (bank ? bank.name : 'بنك الدم'));
    var rTxt = repState.range === 'custom' ? ('من ' + (repState.from || '—') + ' إلى ' + (repState.to || '—')) : (RANGE_LABEL[repState.range] || '');
    $('#printRepMeta').text('الفترة: ' + rTxt + ' · تاريخ الطباعة: ' + fmtDateTime(Date.now()));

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

    if (!data.bookings.length) {
      $('#repFinTxBody').html('<tr><td colspan="7" class="text-center text-muted py-4">لا توجد معاملات مطابقة للفلتر الحالي</td></tr>');
    } else {
      $('#repFinTxBody').html(data.bookings.map(function (b) {
        var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
        return '<tr>' +
          '<td class="ltr fw-bold small">' + WD.esc(b.code) + '</td>' +
          '<td class="small">' + fmtDateTime(b.createdAt) + '</td>' +
          '<td><b>' + WD.esc(b.patient) + '</b></td>' +
          '<td class="small">' + WD.esc(WD.itemsText(items)) + '</td>' +
          '<td class="small">' + WD.esc(b.tierTitle || '—') + (b.donorsRequired ? ' (' + b.donorsRequired + ' متبرع)' : '') + '</td>' +
          '<td class="fw-800 text-wd">' + (b.total || 0).toLocaleString('ar-EG') + '</td>' +
          '<td><span class="wd-status ' + b.status + '">' + WD.esc(STATUS_AR[b.status] || b.status) + '</span></td>' +
        '</tr>';
      }).join(''));
    }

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

    // Tab 3: All Registered Patients
    if (!data.allRegistered.length) {
      $('#repPatientsBody').html('<tr><td colspan="10" class="text-center text-muted py-4">لا يوجد عملاء مسجلون مطابقون للفلتر الحالي</td></tr>');
    } else {
      $('#repPatientsBody').html(data.allRegistered.map(function (rec, idx) {
        var p = rec.patient;
        return '<tr>' +
          '<td><b>' + (idx + 1) + '</b></td>' +
          '<td class="fw-800">' + WD.esc(p.name) + '</td>' +
          '<td class="ltr small">' + WD.esc(p.phone) + '</td>' +
          '<td class="ltr fw-bold text-wd">' + WD.esc(p.bloodType || '—') + '</td>' +
          '<td>' + chronicBadges(p) + '</td>' +
          '<td>' + rec.orders + '</td>' +
          '<td class="fw-800 text-wd">' + rec.bags + '</td>' +
          '<td class="fw-800 text-success">' + rec.totalSpent.toLocaleString('ar-EG') + '</td>' +
          '<td>' + rec.donors + '</td>' +
          '<td class="small">' + fmtDate(rec.lastAt) + '</td>' +
        '</tr>';
      }).join(''));
    }

    // Tab 4: Full Operations Log (with search)
    renderReportLog();
  }

  function renderReportLog() {
    if (!lastReportData) return;
    var q = $.trim(repState.search || '').toLowerCase();
    var list = lastReportData.bookings.filter(function (b) {
      if (!q) return true;
      return (b.code || '').toLowerCase().indexOf(q) !== -1 ||
             (b.patient || '').toLowerCase().indexOf(q) !== -1 ||
             (b.phone || '').indexOf(q) !== -1;
    });
    if (!list.length) {
      $('#repLogBody').html('<tr><td colspan="9" class="text-center text-muted py-4">لا توجد عمليات مطابقة</td></tr>');
      return;
    }
    $('#repLogBody').html(list.map(function (b) {
      var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
      var src = b.source === 'request' ? 'طلب موحّد' : 'حجز مباشر';
      return '<tr>' +
        '<td class="ltr fw-bold small">' + WD.esc(b.code) + '</td>' +
        '<td class="small">' + fmtDateTime(b.createdAt) + '</td>' +
        '<td><b>' + WD.esc(b.patient) + '</b><div class="small text-muted ltr">' + WD.esc(b.phone) + '</div></td>' +
        '<td><span class="wd-chip py-0 px-2 small">' + src + '</span></td>' +
        '<td class="small">' + WD.esc(WD.itemsText(items)) + '</td>' +
        '<td class="fw-bold">' + (b.bags || 0) + '</td>' +
        '<td class="fw-800 text-wd">' + (b.total || 0).toLocaleString('ar-EG') + '</td>' +
        '<td>' + (b.donorsRequired || 0) + '</td>' +
        '<td><span class="wd-status ' + b.status + '">' + WD.esc(STATUS_AR[b.status] || b.status) + '</span></td>' +
      '</tr>';
    }).join(''));
  }

  /* ---------- Export CSV (UTF-8 BOM for Arabic Excel) ---------- */
  function csvCell(v) {
    var s = String(v == null ? '' : v).replace(/"/g, '""');
    return '"' + s + '"';
  }

  function exportCurrentReportCsv() {
    if (!lastReportData) return;
    var rows = [];
    var tab = repState.activeTab;

    if (tab === 'patients') {
      rows.push(['الترتيب', 'الاسم', 'الموبايل', 'الفصيلة', 'الأمراض المزمنة', 'عدد الطلبات', 'الوحدات', 'المدفوعات (ج.م)', 'المتبرعون', 'آخر طلب']);
      lastReportData.allRegistered.forEach(function (rec, idx) {
        var p = rec.patient;
        var ch = (p.chronic || []).map(function (c) { return WD.chronicLabel(c); }).join(' / ');
        rows.push([idx + 1, p.name, p.phone, p.bloodType || '', ch || 'لا يوجد', rec.orders, rec.bags, rec.totalSpent, rec.donors, fmtDate(rec.lastAt)]);
      });
    } else if (tab === 'products') {
      rows.push(['المشتق', 'الرصيد الحالي', 'الوحدات المسحوبة', 'عدد الطلبات', 'الإيراد (ج.م)']);
      lastReportData.byKind.forEach(function (r) {
        rows.push([WD.kindLabel(r.kind), r.stock, r.bags, r.orders, r.revenue]);
      });
    } else {
      rows.push(['الكود', 'التاريخ', 'العميل', 'الموبايل', 'المصدر', 'المشتقات', 'الوحدات', 'الإجمالي (ج.م)', 'المتبرعون', 'الحالة']);
      lastReportData.bookings.forEach(function (b) {
        var items = (b.items && b.items.length) ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
        rows.push([b.code, fmtDateTime(b.createdAt), b.patient, b.phone, b.source === 'request' ? 'طلب موحّد' : 'حجز مباشر', WD.itemsText(items), b.bags || 0, b.total || 0, b.donorsRequired || 0, STATUS_AR[b.status] || b.status]);
      });
    }

    var csv = '\uFEFF' + rows.map(function (r) { return r.map(csvCell).join(','); }).join('\r\n');
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = 'waslet-dam-report-' + tab + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    wdToast('تم تصدير التقرير بصيغة Excel (CSV) بنجاح');
  }

  /* ---------- Init & Event Binding ---------- */
  function init(bankId, navigateFn) {
    currentBankId = bankId;
    onNavigateSection = navigateFn;

    // Populate report dropdowns once
    if ($('#repKind option').length <= 1) {
      WD.PRODUCTS.forEach(function (p) { $('#repKind').append($('<option>').val(p.id).text(p.label)); });
    }
    if ($('#repType option').length <= 1) {
      WD.TYPES.forEach(function (t) { $('#repType').append($('<option>').val(t).text(t)); });
    }

    // Overview filter events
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

    $('#ovOpenReportsBtn').on('click', function () {
      repState.range = ovState.range;
      repState.from = ovState.from;
      repState.to = ovState.to;
      $('#repRange').val(repState.range);
      $('#repFrom').val(repState.from);
      $('#repTo').val(repState.to);
      if (onNavigateSection) onNavigateSection('reports', true);
      renderReports();
    });

    // Reports filter events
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
    $('#repLogSearch').on('input', function () { repState.search = this.value; renderReportLog(); });
    $('#reportSubTabs').on('shown.bs.tab', 'button[data-rep]', function () {
      repState.activeTab = $(this).data('rep');
    });

    $('#repExportCsvBtn').on('click', exportCurrentReportCsv);
    $('#repPrintBtn').on('click', function () { window.print(); });
  }

  window.WDDashAnalytics = {
    init: init,
    renderOverview: renderOverview,
    renderReports: renderReports,
    refresh: function () { renderOverview(); renderReports(); }
  };
})(window, jQuery);
