/* =========================================================
   وصلة دم | Patient home page logic
   ========================================================= */
$(function () {
  'use strict';

  var state = {
    kind: 'blood',
    type: null,
    filter: 'nearest',
    gov: '',
    sort: 'distance',
    loc: null,          // {lat, lng, label}
    searched: false
  };

  /* ---------- Init UI ---------- */
  $('#year').text(new Date().getFullYear());
  WD.GOVS.forEach(function (g) { $('#govSelect').append($('<option>').val(g).text(g)); });

  function renderTypeGrid() {
    var banks = WD.getBanks();
    var html = WD.TYPES.map(function (t, i) {
      var total = banks.reduce(function (s, b) { return s + (b.stock[state.kind][t] || 0); }, 0);
      var id = 'type' + i;
      return '<div>' +
        '<input type="radio" class="btn-check" name="btype" id="' + id + '" value="' + t + '"' + (state.type === t ? ' checked' : '') + '>' +
        '<label class="wd-type-btn w-100" for="' + id + '">' +
        '<span class="t">' + t + '</span>' +
        '<span class="c ' + (total ? '' : 'zero') + '">' + (total ? total + ' كيس' : 'غير متوفر') + '</span>' +
        '</label></div>';
    }).join('');
    $('#typeGrid').html(html);
  }

  function animateNumber($el, to) {
    var from = parseInt($el.text().replace(/\D/g, ''), 10) || 0;
    $({ n: from }).animate({ n: to }, {
      duration: 700,
      step: function (n) { $el.text(Math.round(n).toLocaleString('ar-EG')); },
      complete: function () { $el.text(to.toLocaleString('ar-EG')); }
    });
  }

  function renderStats() {
    var banks = WD.getBanks();
    animateNumber($('#statBanks'), banks.length);
    animateNumber($('#statBlood'), banks.reduce(function (s, b) { return s + WD.totals(b, 'blood'); }, 0));
    animateNumber($('#statPlasma'), banks.reduce(function (s, b) { return s + WD.totals(b, 'plasma'); }, 0));
    animateNumber($('#statDonors'), banks.reduce(function (s, b) { return s + (b.donors || 0); }, 0));
  }

  /* ---------- Location ---------- */
  function ensureLocation() {
    var d = $.Deferred();
    if (state.loc) return d.resolve().promise();
    if (!navigator.geolocation) { state.loc = WD.DEFAULT_LOCATION; return d.resolve().promise(); }
    navigator.geolocation.getCurrentPosition(function (pos) {
      state.loc = { lat: pos.coords.latitude, lng: pos.coords.longitude, label: 'موقعك الحالي' };
      d.resolve();
    }, function () {
      state.loc = WD.DEFAULT_LOCATION;
      wdToast('تعذر تحديد موقعك، تم استخدام وسط القاهرة كموقع افتراضي', 'info');
      d.resolve();
    }, { timeout: 6000, maximumAge: 600000 });
    return d.promise();
  }

  /* ---------- Results ---------- */
  function skeleton() {
    var card = '<div class="col-md-6 col-xl-4"><div class="wd-skel">' +
      '<div class="d-flex gap-3 mb-4"><div class="s" style="width:52px;height:52px;border-radius:16px"></div><div class="flex-grow-1"><div class="s mb-2" style="height:16px;width:80%"></div><div class="s" style="height:12px;width:50%"></div></div></div>' +
      '<div class="s mb-3" style="height:90px;border-radius:16px"></div>' +
      '<div class="d-flex gap-2 mb-4"><div class="s flex-grow-1" style="height:52px"></div><div class="s flex-grow-1" style="height:52px"></div></div>' +
      '<div class="s" style="height:44px"></div></div></div>';
    $('#resultsGrid').html(card + card + card);
  }

  function getResults() {
    var loc = state.loc || WD.DEFAULT_LOCATION;
    var list = WD.getBanks().map(function (b) {
      var rules = WD.getRulesForProduct(b, state.kind, state.type);
      var minTierPrice = rules.tiers.reduce(function (min, t) {
        return t.pricePerBag < min ? t.pricePerBag : min;
      }, rules.tiers[0] ? rules.tiers[0].pricePerBag : b.price[state.kind]);
      return $.extend({}, b, {
        qty: b.stock[state.kind][state.type] || 0,
        dist: WD.distanceKm(loc, b),
        unitPrice: minTierPrice,
        productRules: rules
      });
    }).filter(function (b) { return b.qty > 0; });

    if (state.filter === 'gov' && state.gov) {
      list = list.filter(function (b) { return b.gov === state.gov; });
    }
    var sorters = {
      distance: function (a, b) { return a.dist - b.dist; },
      qty: function (a, b) { return b.qty - a.qty || a.dist - b.dist; },
      price: function (a, b) { return a.unitPrice - b.unitPrice || a.dist - b.dist; }
    };
    return list.sort(sorters[state.sort]);
  }

  function cardHtml(b, i) {
    var lvl = WD.level(b.qty);
    var pct = Math.min(100, Math.round(b.qty / 20 * 100));
    var kindTxt = state.kind === 'blood' ? 'كيس دم' : 'كيس بلازما';
    var icon = b.kind === 'center' ? 'bi-droplet-half' : (b.kind === 'bank' ? 'bi-bank2' : 'bi-hospital');
    var nearest = state.sort === 'distance' && i === 0 && state.filter !== 'all';

    var rules = b.productRules || WD.getRulesForProduct(b, state.kind, state.type);
    var priceRowsHtml = rules.tiers.map(function (t) {
      var dIcon = (t.donorsPerBag <= 0 || t.donorScope === 'none')
        ? 'bi-check2-circle'
        : (t.donorScope === 'same' ? 'bi-droplet-half' : 'bi-people-fill');
      return '<div class="wd-price-row">' +
        '<b class="wd-pr-price">' + t.pricePerBag.toLocaleString('ar-EG') + ' ج.م</b>' +
        '<span class="wd-pr-sep">-</span>' +
        '<span class="wd-pr-donor"><i class="bi ' + dIcon + '"></i> ' + WD.esc(WD.formatDonorReq(t, 1)) + '</span>' +
      '</div>';
    }).join('');

    var customOrPreset = (rules.rule && rules.rule.customTerm)
      ? rules.rule.customTerm
      : (rules.presetName ? rules.presetName + (rules.termText ? ' — ' + rules.termText : '') : '');
    var termHtml = customOrPreset
      ? '<div class="wd-card-term" title="' + WD.esc(customOrPreset) + '"><i class="bi bi-shield-check text-wd"></i><span class="text-truncate">' + WD.esc(customOrPreset) + '</span></div>'
      : '';

    return '<div class="col-md-6 col-xl-4"><article class="wd-bank-card" style="animation-delay:' + (i * 60) + 'ms">' +
      '<div class="top">' +
        '<div class="avatar"><i class="bi ' + icon + '"></i></div>' +
        '<div class="flex-grow-1 min-w-0">' +
          '<div class="d-flex flex-wrap gap-1 mb-1">' +
            '<span class="wd-badge-kind">' + WD.KIND_LABELS[b.kind] + '</span>' +
            (nearest ? '<span class="wd-badge-kind text-wd bg-wd-soft border-0"><i class="bi bi-lightning-charge-fill"></i> الأقرب إليك</span>' : '') +
          '</div>' +
          '<h3>' + WD.esc(b.name) + (b.verified ? ' <i class="bi bi-patch-check-fill wd-verified" title="موثّق"></i>' : '') + '</h3>' +
          '<div class="meta">' +
            '<span><i class="bi bi-geo-alt-fill"></i> ' + WD.esc(b.gov) + '</span>' +
            '<span><i class="bi bi-signpost-2-fill"></i> ' + WD.formatDistance(b.dist) + '</span>' +
            '<span><i class="bi bi-clock-fill"></i> ' + WD.esc(b.hours) + '</span>' +
          '</div>' +
        '</div>' +
      '</div>' +
      '<div class="wd-stock-box">' +
        '<div class="type-badge">' + state.type + '</div>' +
        '<div class="flex-grow-1">' +
          '<div class="d-flex justify-content-between align-items-end">' +
            '<div class="qty">' + b.qty + ' <small>' + kindTxt + '</small></div>' +
            '<small class="fw-bold ' + lvl.txt + '">' + lvl.label + '</small>' +
          '</div>' +
          '<div class="wd-level"><span class="' + lvl.bar + '" style="width:' + pct + '%"></span></div>' +
        '</div>' +
      '</div>' +
      '<div class="wd-card-pricing">' +
        '<div class="wd-pricing-head">' +
          '<span><i class="bi bi-cash-coin text-wd ms-1"></i> سعر الكيس وشروط المتبرعين</span>' +
          (b.emergencyFree ? '<span class="wd-emg-tag"><i class="bi bi-heart-pulse-fill ms-1"></i>طوارئ مجاناً</span>' : '') +
        '</div>' +
        '<div class="wd-price-rows">' + priceRowsHtml + '</div>' +
        termHtml +
      '</div>' +
      '<div class="wd-updated"><i class="bi bi-arrow-repeat"></i> آخر تحديث للرصيد ' + WD.timeAgo(b.updatedAt) + '</div>' +
      '<div class="foot">' +
        '<button type="button" class="btn btn-wd js-book" data-id="' + b.id + '"><i class="bi bi-calendar2-plus ms-1"></i> احجز الآن</button>' +
        '<a class="btn btn-wd-light wd-icon-btn" href="tel:' + b.phone + '" title="اتصال" aria-label="اتصال"><i class="bi bi-telephone-fill"></i></a>' +
        '<a class="btn btn-wd-light wd-icon-btn" target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + b.lat + ',' + b.lng + '" title="الموقع على الخريطة" aria-label="الخريطة"><i class="bi bi-map-fill"></i></a>' +
      '</div>' +
    '</article></div>';
  }

  function renderResults() {
    var list = getResults();
    var kindTxt = state.kind === 'blood' ? 'دم' : 'بلازما';
    var totalBags = list.reduce(function (s, b) { return s + b.qty; }, 0);
    var filterTxt = state.filter === 'nearest' ? '<i class="bi bi-geo-alt-fill"></i> ' + WD.esc((state.loc || WD.DEFAULT_LOCATION).label)
      : state.filter === 'gov' ? '<i class="bi bi-map-fill"></i> ' + WD.esc(state.gov) : '<i class="bi bi-grid-fill"></i> كل المحافظات';

    $('#resultsHead').removeClass('d-none');
    $('#resultsSummary').html(
      '<span class="fw-800">' + list.length + ' نتيجة</span>' +
      '<span class="wd-chip red"><i class="bi bi-droplet-fill"></i> ' + kindTxt + ' · <span class="ltr">' + state.type + '</span></span>' +
      '<span class="wd-chip">' + filterTxt + '</span>' +
      '<span class="wd-chip"><i class="bi bi-box-seam"></i> ' + totalBags + ' كيس متاح</span>'
    );

    if (!list.length) {
      $('#resultsGrid').html('<div class="col-12"><div class="wd-empty">' +
        '<div class="ic"><i class="bi bi-emoji-frown"></i></div>' +
        '<h3 class="h5 fw-800">لا تتوفر فصيلة <span class="ltr">' + state.type + '</span> (' + kindTxt + ') حالياً' + (state.filter === 'gov' ? ' في ' + WD.esc(state.gov) : '') + '</h3>' +
        '<p class="text-muted">جرّب البحث في كل المحافظات، أو اختر ' + (state.kind === 'blood' ? 'البلازما' : 'الدم') + ' بدلاً من ذلك.</p>' +
        '<button class="btn btn-wd-outline js-search-all"><i class="bi bi-grid-fill ms-1"></i> ابحث في كل المحافظات</button>' +
        '</div></div>');
      return;
    }
    $('#resultsGrid').html(list.map(cardHtml).join(''));
  }

  function runSearch(scroll) {
    if (!state.type) {
      $('#typeGrid').removeClass('wd-shake');
      void $('#typeGrid')[0].offsetWidth;
      $('#typeGrid').addClass('wd-shake');
      wdToast('من فضلك اختر فصيلة الدم المطلوبة أولاً', 'error');
      return;
    }
    if (state.filter === 'gov' && !state.gov) {
      $('#govSelect').addClass('is-invalid').focus();
      wdToast('من فضلك اختر المحافظة', 'error');
      return;
    }
    state.searched = true;
    skeleton();
    if (scroll) $('html, body').animate({ scrollTop: $('#results').offset().top - 80 }, 450);

    var locReady = state.filter === 'nearest' || state.sort === 'distance' ? ensureLocation() : $.Deferred().resolve().promise();
    locReady.then(function () { setTimeout(renderResults, 400); });
  }

  /* ---------- Events: search form ---------- */
  $('input[name="kind"]').on('change', function () {
    state.kind = this.value;
    renderTypeGrid();
    if (state.searched) runSearch(false);
  });

  $('#typeGrid').on('change', 'input[name="btype"]', function () {
    state.type = this.value;
    if (state.searched) runSearch(false);
  });

  $('input[name="filter"]').on('change', function () {
    state.filter = this.value;
    state.sort = state.filter === 'all' ? 'qty' : 'distance';
    $('#sortSelect').val(state.sort);
    if (state.filter === 'gov') {
      if (!state.gov) { $('#govSelect').focus(); return; }
    } else {
      $('#govSelect').removeClass('is-invalid');
    }
    if (state.searched) runSearch(false);
  });

  $('#govSelect').on('change', function () {
    state.gov = this.value;
    $(this).removeClass('is-invalid');
    if (state.gov) {
      $('#fGov').prop('checked', true);
      state.filter = 'gov';
      state.sort = 'distance';
      $('#sortSelect').val('distance');
      if (state.searched) runSearch(false);
    }
  });

  $('#sortSelect').on('change', function () {
    state.sort = this.value;
    if (state.searched) runSearch(false);
  });

  $('#searchForm').on('submit', function (e) { e.preventDefault(); runSearch(true); });

  $('#resultsGrid').on('click', '.js-search-all', function () {
    $('#fAll').prop('checked', true).trigger('change');
  });

  /* ---------- Booking redirect ---------- */
  $('#resultsGrid').on('click', '.js-book', function () {
    var bank = WD.getBank($(this).data('id'));
    var qty = bank ? (bank.stock[state.kind][state.type] || 0) : 0;
    if (!qty) { wdToast('عذراً، نفدت الكمية للتو. تم تحديث النتائج.', 'error'); renderResults(); return; }

    var url = 'booking.html?bank=' + encodeURIComponent(bank.id) +
              '&kind=' + encodeURIComponent(state.kind) +
              '&type=' + encodeURIComponent(state.type);
    window.location.href = url;
  });

  /* ---------- Live sync with dashboard (other tabs) ---------- */
  window.addEventListener('storage', function (e) {
    if (e.key !== WD.STORE_KEY) return;
    renderTypeGrid(); renderStats();
    if (state.searched && state.type) renderResults();
  });

  /* ---------- Boot ---------- */
  renderTypeGrid();
  renderStats();
});
