/* =========================================================
   وصلة دم | Booking & Blood Request page logic
   Supports all 7 blood products, optional patient auto-fill,
   and de-duplicated document uploads via WDUI / WD.
   ========================================================= */
$(function () {
  'use strict';

  var rowUid = 0;

  /* ---------- Parse URL params & load bank ---------- */
  var params = new URLSearchParams(window.location.search);
  var bankId = params.get('bank');
  var reqKind = WD.isKind(params.get('kind')) ? params.get('kind') : 'blood';
  var reqType = params.get('type');

  var bank = (bankId && WD.getBank(bankId)) || WD.getBanks()[0];
  if (!bank) {
    wdToast('لم يتم العثور على بيانات بنك الدم', 'error');
    return;
  }

  var tiers = WD.getBankTiers(bank);
  var patient = WD.currentPatient();

  var state = {
    rows: [],
    selectedTierId: tiers[0].id
  };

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

  function getTotalBags() {
    return state.rows.reduce(function (sum, r) { return sum + (parseInt(r.bags, 10) || 0); }, 0);
  }

  function getSelectedTier() {
    var active = WD.getEffectiveTiersForItems(bank, state.rows).tiers;
    return active.filter(function (t) { return t.id === state.selectedTierId; })[0] || active[0];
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

  /* ---------- 3. Order Builder ---------- */
  function renderOrderRows() {
    var html = state.rows.map(function (r, idx) {
      var prod = WD.product(r.kind);
      var availTypes = availableTypesForKind(r.kind, r.uid);
      var maxStock = stockOf(r.kind, r.type);
      var maxAllowed = Math.min(maxStock, 20);
      if (r.bags > maxAllowed) r.bags = Math.max(1, maxAllowed);

      var kindOpts = WDUI.productOptions(r.kind, function (k) {
        return availableTypesForKind(k, r.uid).length === 0;
      });
      var typeOptions = availTypes.map(function (t) {
        return '<option value="' + t + '"' + (t === r.type ? ' selected' : '') + '>' + t + ' (متاح: ' + stockOf(r.kind, t) + ')</option>';
      }).join('');

      return '<div class="wd-order-row" data-uid="' + r.uid + '">' +
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<span class="small fw-800 text-wd"><i class="bi ' + prod.icon + ' ms-1"></i> بند #' + (idx + 1) + '</span>' +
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
            '<select class="form-select js-row-type" dir="ltr">' + typeOptions + '</select>' +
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
      '</div>';
    }).join('');

    $('#orderRows').html(html);

    var canAddMore = !!nextAvailableProduct();
    $('#addRowBtn').prop('disabled', !canAddMore);
    $('#addRowHint').toggleClass('d-none', canAddMore);

    renderTiers();
    renderSummary();
  }

  /* ---------- 4. Bank Terms & Payment/Donation Options ---------- */
  function renderTiers() {
    var totalBags = getTotalBags();
    var eff = WD.getEffectiveTiersForItems(bank, state.rows);
    var activeTiers = eff.tiers;
    if (!activeTiers.some(function (t) { return t.id === state.selectedTierId; })) {
      state.selectedTierId = activeTiers[0].id;
    }

    var html = activeTiers.map(function (t, i) {
      var checked = t.id === state.selectedTierId;
      var totalPrice = t.pricePerBag * totalBags;
      var totalDonors = t.donorsPerBag * totalBags;
      var donorText = totalDonors > 0
        ? 'توفير ' + WD.formatDonorsCount(totalDonors) + ' (' + WD.esc(t.donorDesc) + ')'
        : 'بدون متبرعين';

      var perBagHint = totalBags > 1
        ? '<div class="small text-muted mt-1">(' + t.pricePerBag.toLocaleString('ar-EG') + ' ج.م' +
          (t.donorsPerBag > 0 ? ' + ' + WD.formatDonorsCount(t.donorsPerBag) : '') + ' لكل وحدة × ' + totalBags + ')</div>'
        : '';

      return '<div>' +
        '<input type="radio" class="btn-check js-tier-radio" name="bankTier" id="tier_' + t.id + '" value="' + t.id + '"' + (checked ? ' checked' : '') + '>' +
        '<label class="wd-tier-card" for="tier_' + t.id + '">' +
          '<div class="d-flex align-items-start gap-3">' +
            '<span class="wd-tier-radio"></span>' +
            '<div class="flex-grow-1">' +
              '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">' +
                '<div class="d-flex align-items-center gap-2">' +
                  '<span class="fw-800">الخيار ' + (i + 1) + ': ' + WD.esc(t.title) + '</span>' +
                  (t.badge ? '<span class="wd-tier-badge">' + WD.esc(t.badge) + '</span>' : '') +
                '</div>' +
                '<div class="wd-tier-price">' + totalPrice.toLocaleString('ar-EG') + ' ج.م</div>' +
              '</div>' +
              '<div class="d-flex flex-wrap align-items-center gap-2">' +
                '<span class="wd-tier-donor"><i class="bi ' + (totalDonors > 0 ? 'bi-people-fill text-wd' : 'bi-lightning-charge-fill text-wd') + '"></i> ' + donorText + '</span>' +
              '</div>' +
              perBagHint +
            '</div>' +
          '</div>' +
        '</label>' +
      '</div>';
    }).join('');

    $('#tiersList').html(html);

    var termItems = eff.itemTerms.filter(function (it) { return it.termText; });
    if (termItems.length) {
      $('#bankCustomTerms').removeClass('d-none');
      $('#bankCustomTermsBody').html(termItems.map(function (it) {
        return '<div class="mb-2 last-mb-0">' +
          '<span class="wd-chip red ms-1">' + WD.esc(WD.kindShort(it.kind)) + ' · <span class="ltr">' + it.type + '</span></span>' +
          (it.presetName ? '<b class="ms-1">(' + WD.esc(it.presetName) + '):</b> ' : '') +
          '<span>' + WD.esc(it.termText) + '</span>' +
        '</div>';
      }).join(''));
    } else if (bank.termsText) {
      $('#bankCustomTerms').removeClass('d-none');
      $('#bankCustomTermsBody').text(bank.termsText);
    } else {
      $('#bankCustomTerms').addClass('d-none');
    }
  }

  /* ---------- Final Summary ---------- */
  function renderSummary() {
    var totalBags = getTotalBags();
    var tier = getSelectedTier();
    var totalPrice = tier.pricePerBag * totalBags;
    var totalDonors = tier.donorsPerBag * totalBags;

    var byKind = {};
    state.rows.forEach(function (r) { byKind[r.kind] = (byKind[r.kind] || 0) + r.bags; });
    var parts = WD.KIND_IDS.filter(function (k) { return byKind[k]; }).map(function (k) {
      return byKind[k] + ' ' + WD.kindShort(k);
    });

    $('#orderTotalChip').html('<i class="bi bi-box-seam"></i> ' + totalBags + (totalBags === 1 ? ' وحدة / كيس' : ' وحدات / أكياس'));

    var itemsHtml = state.rows.map(function (r) {
      var prod = WD.product(r.kind);
      return '<div class="wd-summary-row">' +
        '<span><span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + r.type + '</span></span></span>' +
        '<span class="fw-800">' + r.bags + ' ' + WD.esc(prod.unit) + '</span>' +
      '</div>';
    }).join('');
    $('#summaryItems').html(itemsHtml);

    $('#summaryBags').text(totalBags);
    $('#summaryKindsNote').text(parts.join(' · '));
    $('#summaryPrice').text(totalPrice.toLocaleString('ar-EG') + ' ج.م');
    $('#summaryTierName').text(tier.title);
    $('#summaryDonors').text(totalDonors > 0 ? totalDonors : '0');
    $('#summaryDonorScope').text(totalDonors > 0 ? WD.formatDonorsCount(totalDonors) + ' (' + tier.donorDesc + ')' : 'لا يلزم اصطحاب متبرعين');
  }

  /* ---------- Events: Order Builder & Tiers ---------- */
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
    renderOrderRows();
  });

  $('#orderRows').on('change', '.js-row-type', function () {
    var uid = +$(this).closest('.wd-order-row').data('uid');
    var row = findRow(uid);
    row.type = this.value;
    row.bags = Math.min(row.bags, stockOf(row.kind, row.type));
    renderOrderRows();
  });

  $('#orderRows').on('click', '.js-qty-plus', function () {
    var uid = +$(this).closest('.wd-order-row').data('uid');
    var row = findRow(uid);
    var maxAllowed = Math.min(stockOf(row.kind, row.type), 20);
    if (row.bags < maxAllowed) { row.bags++; renderOrderRows(); }
  });

  $('#orderRows').on('click', '.js-qty-minus', function () {
    var uid = +$(this).closest('.wd-order-row').data('uid');
    var row = findRow(uid);
    if (row.bags > 1) { row.bags--; renderOrderRows(); }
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
    state.rows.push({ uid: ++rowUid, kind: next.kind, type: next.type, bags: 1 });
    renderOrderRows();
    wdToast('تمت إضافة بند جديد لاختيار مشتق أو فصيلة إضافية من نفس البنك', 'info');
  });

  $('#tiersList').on('change', '.js-tier-radio', function () {
    state.selectedTierId = this.value;
    renderSummary();
  });

  $('#patientPhone').on('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 11);
  });

  /* ---------- 5. Submit & Confirmation Screen ---------- */
  $('#bookingForm').on('submit', function (e) {
    e.preventDefault();
    var valid = true;
    var letterDoc = letterUpload.get();
    var idDoc = idUpload.get();

    if (!letterDoc) {
      $('#docLetterBox').addClass('is-invalid');
      $('#docLetterErr').removeClass('d-none');
      valid = false;
    }
    if (!idDoc) {
      $('#docIdBox').addClass('is-invalid');
      $('#docIdErr').removeClass('d-none');
      valid = false;
    }

    $(this).addClass('was-validated');
    if (!this.checkValidity()) valid = false;

    if (!valid) {
      wdToast('برجاء استكمال المستندات المطلوبة وبيانات التواصل قبل التأكيد', 'error');
      var $firstInvalid = $('.is-invalid, :invalid').first();
      if ($firstInvalid.length) {
        $('html, body').animate({ scrollTop: $firstInvalid.offset().top - 110 }, 350);
      }
      return;
    }

    // Re-check live stock before committing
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

    // Store docs with content-hash de-duplication
    var savedLetter = WDUI.storeDoc(letterDoc);
    var savedId = WDUI.storeDoc(idDoc);

    // Auto-save ID document to logged-in patient account if none saved yet
    patient = WD.currentPatient();
    if (patient && (!patient.idDoc || !patient.idDoc.docId) && savedId.docId) {
      WD.setPatientDoc(patient.id, 'idDoc', { name: savedId.name, docId: savedId.docId });
    }

    // Deduct stock for every item in the order
    var items = state.rows.map(function (r) {
      WD.updateStock(bank.id, r.kind, r.type, -r.bags);
      return { kind: r.kind, type: r.type, bags: r.bags };
    });

    var totalBags = getTotalBags();
    var tier = getSelectedTier();
    var totalPrice = tier.pricePerBag * totalBags;
    var totalDonors = tier.donorsPerBag * totalBags;

    var booking = WD.addBooking({
      bankId: bank.id,
      patientId: patient ? patient.id : null,
      patient: $.trim($('#patientName').val()),
      phone: $('#patientPhone').val(),
      hospital: $.trim($('#patientNotes').val()),
      items: items,
      kind: items[0].kind,
      type: items[0].type,
      bags: totalBags,
      option: tier.id,
      tierTitle: tier.title,
      donorsRequired: totalDonors,
      donorScope: tier.donorDesc,
      total: totalPrice,
      docsUploaded: {
        letter: savedLetter.name,
        letterDocId: savedLetter.docId,
        id: savedId.name,
        idDocId: savedId.docId
      }
    });

    // Show Confirmation Screen
    $('#bookingForm').addClass('d-none');
    $('#confirmSection').removeClass('d-none');

    $('#confCode').text(booking.code);
    $('#confBankName').text(bank.name);
    $('#confBankAddress').text(bank.gov + ' — ' + bank.address);
    $('#confBankHours').html('<i class="bi bi-clock-fill text-wd ms-1"></i>' + WD.esc(bank.hours));
    $('#confBankPhone').html('<i class="bi bi-telephone-fill text-wd ms-1"></i><span class="ltr">' + WD.esc(bank.phone) + '</span>');
    $('#confMapBtn').attr('href', 'https://www.google.com/maps?q=' + bank.lat + ',' + bank.lng);
    $('#confCallBtn').attr('href', 'tel:' + bank.phone);

    $('#confItems').html(items.map(function (it) {
      var prod = WD.product(it.kind);
      return '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span> (' + it.bags + ' ' + WD.esc(prod.unit) + ')</span>';
    }).join(''));
    $('#confBags').text(totalBags);
    $('#confPrice').text(totalPrice.toLocaleString('ar-EG') + ' ج.م');
    $('#confDonors').text(totalDonors > 0 ? totalDonors + ' متبرع' : '0');
    $('#confTierNote').html(
      '<i class="bi bi-info-circle-fill text-wd ms-1"></i> ' +
      'النظام المختار: <b>' + WD.esc(tier.title) + '</b> — ' +
      (totalDonors > 0 ? 'يرجى اصطحاب <b>' + WD.formatDonorsCount(totalDonors) + ' (' + WD.esc(tier.donorDesc) + ')</b> عند التوجه للمستشفى.' : 'لا يلزم اصطحاب متبرعين.')
    );

    $('html, body').animate({ scrollTop: 0 }, 350);
    wdToast('تم تأكيد الحجز بنجاح وتحديث رصيد بنك الدم', 'success');
  });

  $('#copyCodeBtn').on('click', function () {
    var code = $('#confCode').text();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code).then(function () {
        wdToast('تم نسخ رقم الحجز: ' + code, 'info');
      });
    } else {
      wdToast('رقم الحجز: ' + code, 'info');
    }
  });

  /* ---------- Boot ---------- */
  renderBankHeader();
  letterUpload = WDUI.bindUpload({ box: '#docLetterBox', input: '#docLetterInput', err: '#docLetterErr' });
  idUpload = WDUI.bindUpload({ box: '#docIdBox', input: '#docIdInput', err: '#docIdErr' });
  applyPatientPrefill();

  // Seed initial row from query params or first available product
  if (reqType && stockOf(reqKind, reqType) > 0) {
    state.rows.push({ uid: ++rowUid, kind: reqKind, type: reqType, bags: 1 });
  } else {
    var first = nextAvailableProduct();
    if (first) {
      state.rows.push({ uid: ++rowUid, kind: first.kind, type: first.type, bags: 1 });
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
