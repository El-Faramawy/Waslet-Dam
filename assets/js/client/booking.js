/* =========================================================
   وصلة دم | Booking & Blood Request page logic
   - Supports mixed orders (e.g. 2x Blood A+ + 2x Platelets A+)
     where each item has its own prices, donor tiers & terms
   - Optional patient auto-fill & content-hash de-duplicated docs
   ========================================================= */
$(function () {
  'use strict';

  var rowUid = 0;

  var params = new URLSearchParams(window.location.search);
  var bankId = params.get('bank');
  var reqKind = WD.isKind(params.get('kind')) ? params.get('kind') : 'blood';
  var reqType = params.get('type');

  var bank = (bankId && WD.getBank(bankId)) || WD.getBanks()[0];
  if (!bank) {
    wdToast('لم يتم العثور على بيانات بنك الدم', 'error');
    return;
  }

  var patient = WD.currentPatient();
  var state = { rows: [] }; // each row: { uid, kind, type, bags, tierId }

  var letterUpload = null;
  var idUpload = null;

  /* ---------- Helpers ---------- */
  function refreshBank() { bank = WD.getBank(bank.id) || bank; }
  function stockOf(kind, type) { return WD.stockOf(bank, kind, type); }

  function isPairUsed(kind, type, excludeUid) {
    return state.rows.some(function (r) {
      return r.uid !== excludeUid && r.kind === kind && r.type === type;
    });
  }

  function availableTypesForKind(kind, excludeUid) {
    return WD.TYPES.filter(function (t) {
      return stockOf(kind, t) > 0 && !isPairUsed(kind, t, excludeUid);
    });
  }

  function nextAvailableProduct() {
    var all = WD.getAvailableProducts(bank);
    for (var i = 0; i < all.length; i++) {
      if (!isPairUsed(all[i].kind, all[i].type, null)) return all[i];
    }
    return null;
  }

  function ensureRowTier(row) {
    var info = WD.getRulesForProduct(bank, row.kind, row.type);
    if (!info.tiers.some(function (t) { return t.id === row.tierId; })) {
      row.tierId = info.tiers[0] ? info.tiers[0].id : '';
    }
    return info;
  }

  /* ---------- Render Bank Header ---------- */
  function renderBankHeader() {
    $('#heroBankName').html(
      WD.esc(bank.name) +
      (bank.verified ? ' <i class="bi bi-patch-check-fill text-white opacity-75 fs-5" title="بنك دم موثّق"></i>' : '')
    );
    $('#heroBankMeta').html(
      '<span><i class="bi bi-geo-alt-fill ms-1"></i>' + WD.esc(bank.gov) + ' — ' + WD.esc(bank.address) + '</span>' +
      '<span><i class="bi bi-clock-fill ms-1"></i>' + WD.esc(bank.hours) + '</span>' +
      '<span><i class="bi bi-telephone-fill ms-1"></i><span class="ltr">' + WD.esc(bank.phone) + '</span></span>'
    );
    $('#heroMapLink').attr('href', 'https://www.google.com/maps?q=' + bank.lat + ',' + bank.lng);
  }

  /* ---------- Patient Auto-Fill Strip ---------- */
  function applyPatientPrefill() {
    patient = WD.currentPatient();
    var $strip = $('#patientStrip');

    if (patient) {
      var chronicHtml = '';
      if (patient.chronic && patient.chronic.length) {
        chronicHtml = ' · <span class="text-success">' +
          patient.chronic.map(function (cid) {
            return WD.esc(cid === 'other' && patient.chronicOther ? patient.chronicOther : WD.chronicLabel(cid));
          }).join('، ') + '</span>';
      }
      $strip.html(
        '<div class="wd-patient-strip">' +
          '<span class="ic"><i class="bi bi-person-check-fill"></i></span>' +
          '<div class="flex-grow-1">' +
            '<div>مرحباً ' + WD.esc(patient.name) + ' — تم ملء بياناتك ومستنداتك المحفوظة تلقائياً' + chronicHtml + '</div>' +
            '<small class="text-muted fw-semibold">لا داعي لإعادة رفع صورة البطاقة إن كانت محفوظة في حسابك.</small>' +
          '</div>' +
          '<a href="account.html" class="btn btn-sm btn-outline-success">إدارة حسابي</a>' +
        '</div>'
      );

      if (!$('#patientName').val()) $('#patientName').val(patient.name || '');
      if (!$('#patientPhone').val()) $('#patientPhone').val(patient.phone || '');
      if (!$('#patientNotes').val() && patient.hospital) $('#patientNotes').val(patient.hospital);

      if (patient.idDoc && patient.idDoc.docId) {
        var idUrl = WD.docUrl(patient.idDoc.docId);
        if (idUrl) idUpload.setSaved({ name: patient.idDoc.name, dataUrl: idUrl, docId: patient.idDoc.docId }, 'محفوظة في حسابك — بدون رفع متكرر');
      }
      if (patient.reportDoc && patient.reportDoc.docId) {
        var repUrl = WD.docUrl(patient.reportDoc.docId);
        if (repUrl) letterUpload.setSaved({ name: patient.reportDoc.name, dataUrl: repUrl, docId: patient.reportDoc.docId }, 'التقرير الطبي المحفوظ في حسابك');
      }
    } else {
      $strip.html(
        '<div class="wd-patient-strip guest">' +
          '<span class="ic"><i class="bi bi-person-plus-fill"></i></span>' +
          '<div class="flex-grow-1">' +
            '<div>تسجيل الدخول اختياري — يمكنك الحجز مباشرة كضيف</div>' +
            '<small class="text-muted fw-semibold">أو سجّل حساب مريض لحفظ بياناتك وصورة البطاقة وتجنب رفعها في كل مرة.</small>' +
          '</div>' +
          '<a href="account.html" class="btn btn-sm btn-wd-outline">تسجيل / دخول</a>' +
        '</div>'
      );
    }
  }

  /* ---------- Per-Item Order Builder (Prices, Tiers & Terms per Row) ---------- */
  function renderOrderRows() {
    var html = state.rows.map(function (r, idx) {
      var prod = WD.product(r.kind);
      var availTypes = availableTypesForKind(r.kind, r.uid);
      var maxStock = stockOf(r.kind, r.type);
      var maxAllowed = Math.min(maxStock, 20);
      if (r.bags > maxAllowed) r.bags = Math.max(1, maxAllowed);

      var info = ensureRowTier(r);
      var kindOpts = WDUI.productOptions(r.kind, function (k) {
        return availableTypesForKind(k, r.uid).length === 0;
      });
      var typeOptions = availTypes.map(function (t) {
        return '<option value="' + t + '"' + (t === r.type ? ' selected' : '') + '>\u200E' + t + '\u200E (متاح: ' + stockOf(r.kind, t) + ')</option>';
      }).join('');

      var tiersHtml = info.tiers.map(function (t) {
        var checked = t.id === r.tierId;
        var subPrice = t.pricePerBag * r.bags;
        var rid = 'rt_' + r.uid + '_' + t.id;
        var dIcon = (t.donorsPerBag <= 0 || t.donorScope === 'none') ? 'bi-lightning-charge-fill text-wd' : 'bi-people-fill text-wd';
        return '<div>' +
          '<input type="radio" class="btn-check js-row-tier" name="rowTier_' + r.uid + '" data-uid="' + r.uid + '" id="' + rid + '" value="' + WD.esc(t.id) + '"' + (checked ? ' checked' : '') + '>' +
          '<label class="wd-mini-tier" for="' + rid + '">' +
            '<div class="mt-top">' +
              '<span class="mt-title">' + WD.esc(t.title) + '</span>' +
              '<span class="mt-price">' + subPrice.toLocaleString('ar-EG') + ' ج.م</span>' +
            '</div>' +
            '<div class="mt-donor"><i class="bi ' + dIcon + '"></i><span>' + WD.esc(WD.formatDonorReq(t, r.bags)) + '</span></div>' +
            (r.bags > 1 ? '<small class="text-muted">(' + t.pricePerBag.toLocaleString('ar-EG') + ' ج.م × ' + r.bags + ')</small>' : '') +
          '</label>' +
        '</div>';
      }).join('');

      var termHtml = info.termText
        ? '<div class="wd-item-term-note"><i class="bi bi-shield-check text-wd flex-shrink-0 mt-1"></i><div>' +
            (info.presetName ? '<b>' + WD.esc(info.presetName) + ':</b> ' : '') +
            WD.esc(info.termText) + '</div></div>'
        : '';

      return '<div class="wd-order-row" data-uid="' + r.uid + '">' +
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<span class="small fw-800 text-wd"><i class="bi ' + prod.icon + ' ms-1"></i> بند #' + (idx + 1) + ' — ' + WD.esc(prod.label) + '</span>' +
          (state.rows.length > 1
            ? '<button type="button" class="btn btn-sm btn-outline-danger border-0 js-remove-row" title="حذف هذا البند"><i class="bi bi-trash ms-1"></i> حذف</button>'
            : '<span class="small text-muted">المنتج الأساسي</span>') +
        '</div>' +
        '<div class="row g-2 align-items-end">' +
          '<div class="col-sm-5">' +
            '<label class="form-label small mb-1">النوع / المشتق</label>' +
            '<select class="form-select js-row-kind">' + kindOpts + '</select>' +
          '</div>' +
          '<div class="col-sm-3">' +
            '<label class="form-label small mb-1">الفصيلة المتوفرة</label>' +
            '<select class="form-select js-row-type">' + typeOptions + '</select>' +
          '</div>' +
          '<div class="col-sm-4">' +
            '<label class="form-label small mb-1 d-flex justify-content-between"><span>عدد ال' + WD.esc(prod.unit) + '</span><span class="text-muted">المتاح: ' + maxStock + '</span></label>' +
            '<div class="wd-stepper w-100 justify-content-between">' +
              '<button type="button" class="js-qty-plus" aria-label="زيادة"' + (r.bags >= maxAllowed ? ' disabled' : '') + '><i class="bi bi-plus-lg"></i></button>' +
              '<input type="text" class="js-qty-val flex-grow-1" value="' + r.bags + '" readonly aria-label="العدد">' +
              '<button type="button" class="js-qty-minus" aria-label="نقصان"' + (r.bags <= 1 ? ' disabled' : '') + '><i class="bi bi-dash-lg"></i></button>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="wd-item-tiers-wrap">' +
          '<div class="small fw-800 text-muted mb-2"><i class="bi bi-tags-fill text-wd ms-1"></i> خيارات السعر والمتبرعين لهذا البند:</div>' +
          '<div class="wd-item-tiers-grid">' + tiersHtml + '</div>' +
          termHtml +
        '</div>' +
      '</div>';
    }).join('');

    $('#orderRows').html(html);
    $('#quickApplyBar').toggleClass('d-none', state.rows.length < 2);

    var canAddMore = !!nextAvailableProduct();
    $('#addRowBtn').prop('disabled', !canAddMore);
    $('#addRowHint').toggleClass('d-none', canAddMore);

    renderSummary();
  }

  /* ---------- Final Itemized Summary ---------- */
  function renderSummary() {
    var sum = WD.summarizeOrder(bank, state.rows);

    var byKind = {};
    sum.items.forEach(function (it) { byKind[it.kind] = (byKind[it.kind] || 0) + it.bags; });
    var parts = WD.KIND_IDS.filter(function (k) { return byKind[k]; }).map(function (k) {
      return byKind[k] + ' ' + WD.kindShort(k);
    });

    $('#orderTotalChip').html('<i class="bi bi-box-seam"></i> ' + sum.totalBags + (sum.totalBags === 1 ? ' وحدة / كيس' : ' وحدات / أكياس'));

    var itemsHtml = sum.items.map(function (it) {
      var prod = WD.product(it.kind);
      return '<div class="wd-summary-row flex-column align-items-stretch gap-1">' +
        '<div class="d-flex justify-content-between align-items-center gap-2">' +
          '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>' +
          '<span class="fw-900 text-wd">' + it.subtotal.toLocaleString('ar-EG') + ' ج.م</span>' +
        '</div>' +
        '<div class="d-flex justify-content-between align-items-center small text-muted">' +
          '<span class="text-truncate">' + WD.esc(it.tierTitle) + '</span>' +
          '<span class="text-nowrap">' + (it.donorsRequired > 0 ? WD.formatDonorsCount(it.donorsRequired) : 'بدون متبرعين') + '</span>' +
        '</div>' +
      '</div>';
    }).join('');
    $('#summaryItems').html(itemsHtml);

    $('#summaryBags').text(sum.totalBags);
    $('#summaryKindsNote').text(parts.join(' · '));
    $('#summaryPrice').text(sum.totalPrice.toLocaleString('ar-EG') + ' ج.م');
    $('#summaryTierName').text(sum.items.length > 1 ? 'مجموع ' + sum.items.length + ' بنود' : (sum.items[0] ? sum.items[0].tierTitle : ''));
    $('#summaryDonors').text(sum.totalDonors > 0 ? sum.totalDonors : '0');
    $('#summaryDonorScope').text(sum.totalDonors > 0 ? sum.donorSummary : 'لا يلزم اصطحاب متبرعين');
  }

  /* ---------- Events ---------- */
  function findRow(uid) {
    return state.rows.filter(function (r) { return r.uid === uid; })[0];
  }

  $('#orderRows').on('change', '.js-row-kind', function () {
    var uid = +$(this).closest('.wd-order-row').data('uid');
    var row = findRow(uid);
    var newKind = this.value;
    var avail = availableTypesForKind(newKind, uid);
    if (!avail.length) {
      wdToast('لا توجد فصائل إضافية متاحة من هذا المشتق في البنك', 'info');
      renderOrderRows();
      return;
    }
    row.kind = newKind;
    if (avail.indexOf(row.type) === -1) row.type = avail[0];
    row.bags = Math.min(row.bags, stockOf(row.kind, row.type));
    row.tierId = '';
    renderOrderRows();
  });

  $('#orderRows').on('change', '.js-row-type', function () {
    var uid = +$(this).closest('.wd-order-row').data('uid');
    var row = findRow(uid);
    row.type = this.value;
    row.bags = Math.min(row.bags, stockOf(row.kind, row.type));
    renderOrderRows();
  });

  $('#orderRows').on('change', '.js-row-tier', function () {
    var row = findRow(+$(this).data('uid'));
    if (row) { row.tierId = this.value; renderSummary(); }
  });

  $('#orderRows').on('click', '.js-qty-plus', function () {
    var row = findRow(+$(this).closest('.wd-order-row').data('uid'));
    var maxAllowed = Math.min(stockOf(row.kind, row.type), 20);
    if (row && row.bags < maxAllowed) { row.bags++; renderOrderRows(); }
  });

  $('#orderRows').on('click', '.js-qty-minus', function () {
    var row = findRow(+$(this).closest('.wd-order-row').data('uid'));
    if (row && row.bags > 1) { row.bags--; renderOrderRows(); }
  });

  $('#orderRows').on('click', '.js-remove-row', function () {
    var uid = +$(this).closest('.wd-order-row').data('uid');
    if (state.rows.length <= 1) return;
    state.rows = state.rows.filter(function (r) { return r.uid !== uid; });
    renderOrderRows();
  });

  $('#addRowBtn').on('click', function () {
    var next = nextAvailableProduct();
    if (!next) return;
    state.rows.push({ uid: ++rowUid, kind: next.kind, type: next.type, bags: 1, tierId: '' });
    renderOrderRows();
    wdToast('تمت إضافة بند جديد — يمكنك اختيار سعره وشروطه بشكل مستقل', 'info');
  });

  $('#quickApplyBar').on('click', '.js-quick-tier', function () {
    var mode = $(this).data('mode');
    state.rows.forEach(function (r) {
      var info = WD.getRulesForProduct(bank, r.kind, r.type);
      if (!info.tiers.length) return;
      if (mode === 'no_donor') {
        var nd = info.tiers.filter(function (t) { return t.donorScope === 'none' || t.donorsPerBag === 0; })[0];
        r.tierId = (nd || info.tiers[0]).id;
      } else {
        var cheap = info.tiers.slice().sort(function (a, b) { return a.pricePerBag - b.pricePerBag; })[0];
        r.tierId = cheap.id;
      }
    });
    renderOrderRows();
    wdToast('تم تطبيق الخيار على جميع البنود — يمكنك تعديل أي بند منفرداً', 'info');
  });

  $('#patientPhone').on('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 11);
  });

  /* ---------- Submit & Confirmation Screen ---------- */
  $('#bookingForm').on('submit', function (e) {
    e.preventDefault();
    var valid = true;
    var letterDoc = letterUpload.get();
    var idDoc = idUpload.get();

    if (!letterDoc) { $('#docLetterBox').addClass('is-invalid'); $('#docLetterErr').removeClass('d-none'); valid = false; }
    if (!idDoc) { $('#docIdBox').addClass('is-invalid'); $('#docIdErr').removeClass('d-none'); valid = false; }

    $(this).addClass('was-validated');
    if (!this.checkValidity()) valid = false;

    if (!valid) {
      wdToast('برجاء استكمال المستندات المطلوبة وبيانات التواصل قبل التأكيد', 'error');
      var $firstInvalid = $('.is-invalid, :invalid').first();
      if ($firstInvalid.length) $('html, body').animate({ scrollTop: $firstInvalid.offset().top - 110 }, 350);
      return;
    }

    refreshBank();
    for (var i = 0; i < state.rows.length; i++) {
      var r = state.rows[i];
      var liveQty = stockOf(r.kind, r.type);
      if (r.bags > liveQty) {
        wdToast('تغيّر الرصيد المتاح لـ ' + WD.kindShort(r.kind) + ' ' + r.type + ' (المتاح الآن ' + liveQty + ')', 'error');
        renderOrderRows();
        return;
      }
    }

    var savedLetter = WDUI.storeDoc(letterDoc);
    var savedId = WDUI.storeDoc(idDoc);

    patient = WD.currentPatient();
    if (patient && (!patient.idDoc || !patient.idDoc.docId) && savedId.docId) {
      WD.setPatientDoc(patient.id, 'idDoc', { name: savedId.name, docId: savedId.docId });
    }

    var sum = WD.summarizeOrder(bank, state.rows);
    sum.items.forEach(function (it) { WD.updateStock(bank.id, it.kind, it.type, -it.bags); });

    var distinctTitles = [];
    sum.items.forEach(function (it) { if (it.tierTitle && distinctTitles.indexOf(it.tierTitle) === -1) distinctTitles.push(it.tierTitle); });

    var booking = WD.addBooking({
      bankId: bank.id,
      patientId: patient ? patient.id : null,
      patient: $.trim($('#patientName').val()),
      phone: $('#patientPhone').val(),
      hospital: $.trim($('#patientNotes').val()),
      items: sum.items,
      kind: sum.items[0].kind,
      type: sum.items[0].type,
      bags: sum.totalBags,
      option: sum.items.length === 1 ? sum.items[0].tierId : 'mixed',
      tierTitle: distinctTitles.length === 1 ? distinctTitles[0] : 'خيارات مخصصة لكل مشتق',
      donorsRequired: sum.totalDonors,
      donorScope: sum.donorSummary,
      donorGroups: sum.donorGroups,
      total: sum.totalPrice,
      docsUploaded: {
        letter: savedLetter.name,
        letterDocId: savedLetter.docId,
        id: savedId.name,
        idDocId: savedId.docId
      }
    });

    // Confirmation Screen
    $('#bookingForm').addClass('d-none');
    $('#confirmSection').removeClass('d-none');

    $('#confCode').text(booking.code);
    $('#confBankName').text(bank.name);
    $('#confBankAddress').text(bank.gov + ' — ' + bank.address);
    $('#confBankHours').html('<i class="bi bi-clock-fill text-wd ms-1"></i>' + WD.esc(bank.hours));
    $('#confBankPhone').html('<i class="bi bi-telephone-fill text-wd ms-1"></i><span class="ltr">' + WD.esc(bank.phone) + '</span>');
    $('#confMapBtn').attr('href', 'https://www.google.com/maps?q=' + bank.lat + ',' + bank.lng);
    $('#confCallBtn').attr('href', 'tel:' + bank.phone);

    $('#confItems').html(sum.items.map(function (it) {
      var prod = WD.product(it.kind);
      return '<div class="w-100 p-2 px-3 rounded-3 bg-white border d-flex flex-wrap justify-content-between align-items-center gap-2 small">' +
        '<div><span class="wd-chip red ms-1"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>' +
        '<span class="text-muted fw-bold">' + WD.esc(it.tierTitle) + '</span></div>' +
        '<div class="fw-800 text-wd">' + it.subtotal.toLocaleString('ar-EG') + ' ج.م' + (it.donorsRequired ? ' · ' + WD.formatDonorsCount(it.donorsRequired) : '') + '</div>' +
      '</div>';
    }).join(''));
    $('#confBags').text(sum.totalBags);
    $('#confPrice').text(sum.totalPrice.toLocaleString('ar-EG') + ' ج.م');
    $('#confDonors').text(sum.totalDonors > 0 ? sum.totalDonors + ' متبرع' : '0');
    $('#confTierNote').html(
      '<i class="bi bi-info-circle-fill text-wd ms-1"></i> ' +
      (sum.totalDonors > 0 ? 'المتبرعون المطلوب اصطحابهم: <b>' + WD.esc(sum.donorSummary) + '</b>.' : 'لا يلزم اصطحاب متبرعين.')
    );

    $('html, body').animate({ scrollTop: 0 }, 350);
    wdToast('تم تأكيد الحجز بنجاح وتحديث رصيد بنك الدم', 'success');
  });

  $('#copyCodeBtn').on('click', function () {
    var code = $('#confCode').text();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code).then(function () { wdToast('تم نسخ رقم الحجز: ' + code, 'info'); });
    } else {
      wdToast('رقم الحجز: ' + code, 'info');
    }
  });

  /* ---------- Boot ---------- */
  renderBankHeader();
  letterUpload = WDUI.bindUpload({ box: '#docLetterBox', input: '#docLetterInput', err: '#docLetterErr' });
  idUpload = WDUI.bindUpload({ box: '#docIdBox', input: '#docIdInput', err: '#docIdErr' });
  applyPatientPrefill();

  if (reqType && stockOf(reqKind, reqType) > 0) {
    state.rows.push({ uid: ++rowUid, kind: reqKind, type: reqType, bags: 1, tierId: '' });
  } else {
    var first = nextAvailableProduct();
    if (first) {
      state.rows.push({ uid: ++rowUid, kind: first.kind, type: first.type, bags: 1, tierId: '' });
    } else {
      $('#bookingForm').html(
        '<div class="wd-empty">' +
          '<div class="ic"><i class="bi bi-emoji-frown"></i></div>' +
          '<h3 class="h5 fw-800">عذراً، لا توجد أكياس متاحة حالياً في هذا البنك</h3>' +
          '<div class="d-flex flex-wrap justify-content-center gap-2 mt-3">' +
            '<a href="index.html" class="btn btn-wd-outline">العودة للبحث</a>' +
            '<a href="request.html?kind=' + encodeURIComponent(reqKind) + (reqType ? '&type=' + encodeURIComponent(reqType) : '') + '" class="btn btn-wd">إرسال طلب لكل بنوك الدم</a>' +
          '</div>' +
        '</div>'
      );
      return;
    }
  }

  renderOrderRows();
});
