/* =========================================================
   وصلة دم | Booking & Blood Request page logic
   ========================================================= */
$(function () {
  'use strict';

  var KIND_TXT = { blood: 'دم', plasma: 'بلازما' };
  var rowUid = 0;

  /* ---------- Parse URL params & load bank ---------- */
  var params = new URLSearchParams(window.location.search);
  var bankId = params.get('bank');
  var reqKind = params.get('kind') === 'plasma' ? 'plasma' : 'blood';
  var reqType = params.get('type');

  var bank = (bankId && WD.getBank(bankId)) || WD.getBanks()[0];
  if (!bank) {
    wdToast('لم يتم العثور على بيانات بنك الدم', 'error');
    return;
  }

  var tiers = WD.getBankTiers(bank);

  var state = {
    rows: [],
    selectedTierId: tiers[0].id,
    docs: { letter: null, id: null }
  };

  /* ---------- Helpers ---------- */
  function refreshBank() { bank = WD.getBank(bank.id) || bank; }

  function stockOf(kind, type) {
    return (bank.stock[kind] && bank.stock[kind][type]) ? bank.stock[kind][type] : 0;
  }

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

  function formatDonorsCount(n) {
    if (n <= 0) return 'بدون متبرعين';
    if (n === 1) return 'متبرع واحد';
    if (n === 2) return '2 متبرعين';
    if (n <= 10) return n + ' متبرعين';
    return n + ' متبرع';
  }

  function getTotalBags() {
    return state.rows.reduce(function (sum, r) { return sum + (parseInt(r.bags, 10) || 0); }, 0);
  }

  function getActiveTiers() {
    return WD.getEffectiveTiersForItems(bank, state.rows).tiers;
  }

  function getSelectedTier() {
    var active = getActiveTiers();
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

  /* ---------- 2. Document Upload & Preview ---------- */
  function bindUpload(boxSel, inputSel, errSel, docKey) {
    var $box = $(boxSel);
    var $input = $(inputSel);
    var $err = $(errSel);

    function clearDoc() {
      state.docs[docKey] = null;
      $input.val('');
      $box.removeClass('has-file');
      $box.find('.wd-upload-placeholder').removeClass('d-none');
      $box.find('.wd-upload-preview').addClass('d-none').find('img').attr('src', '');
    }

    $box.on('click', function (e) {
      if ($(e.target).closest('.js-remove-file, .js-change-file').length) return;
      if ($box.hasClass('has-file')) return;
      $input[0].click();
    });

    $box.on('click', '.js-change-file', function (e) {
      e.stopPropagation();
      $input[0].click();
    });

    $box.on('click', '.js-remove-file', function (e) {
      e.stopPropagation();
      clearDoc();
    });

    $input.on('change', function () {
      var file = this.files && this.files[0];
      if (!file) return;
      if (file.type.indexOf('image/') !== 0) {
        wdToast('برجاء اختيار ملف صورة صالح (JPG أو PNG)', 'error');
        clearDoc();
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        wdToast('حجم الصورة يجب ألا يتجاوز 5 ميجابايت', 'error');
        clearDoc();
        return;
      }
      var reader = new FileReader();
      reader.onload = function (ev) {
        var rawUrl = ev.target.result;
        // Compress thumbnail so localStorage can store real uploaded images for dashboard preview
        var img = new Image();
        img.onload = function () {
          var storedUrl = rawUrl;
          try {
            var maxW = 700, scale = Math.min(1, maxW / (img.width || maxW));
            var canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            storedUrl = canvas.toDataURL('image/jpeg', 0.72);
          } catch (err) { storedUrl = rawUrl; }
          state.docs[docKey] = { name: file.name, dataUrl: storedUrl };
        };
        img.src = rawUrl;
        state.docs[docKey] = { name: file.name, dataUrl: rawUrl };
        $box.addClass('has-file').removeClass('is-invalid');
        $err.addClass('d-none');
        $box.find('.wd-upload-placeholder').addClass('d-none');
        var $prev = $box.find('.wd-upload-preview').removeClass('d-none');
        $prev.find('img').attr('src', rawUrl);
        $prev.find('.name').text(file.name);
      };
      reader.readAsDataURL(file);
    });
  }

  /* ---------- 3. Order Builder ---------- */
  function renderOrderRows() {
    var html = state.rows.map(function (r, idx) {
      var availTypes = availableTypesForKind(r.kind, r.uid);
      var otherKind = r.kind === 'blood' ? 'plasma' : 'blood';
      var otherKindHasAvail = availableTypesForKind(otherKind, r.uid).length > 0;
      var maxStock = stockOf(r.kind, r.type);
      var maxAllowed = Math.min(maxStock, 10);
      if (r.bags > maxAllowed) r.bags = Math.max(1, maxAllowed);

      var typeOptions = availTypes.map(function (t) {
        return '<option value="' + t + '"' + (t === r.type ? ' selected' : '') + '>' + t + ' (متاح: ' + stockOf(r.kind, t) + ')</option>';
      }).join('');

      return '<div class="wd-order-row" data-uid="' + r.uid + '">' +
        '<div class="d-flex justify-content-between align-items-center mb-2">' +
          '<span class="small fw-800 text-wd"><i class="bi bi-droplet-fill ms-1"></i> بند #' + (idx + 1) + '</span>' +
          (state.rows.length > 1
            ? '<button type="button" class="btn btn-sm btn-outline-danger border-0 js-remove-row" title="حذف هذا البند"><i class="bi bi-trash ms-1"></i> حذف</button>'
            : '<span class="small text-muted">المنتج الأساسي</span>') +
        '</div>' +
        '<div class="row g-2 align-items-end">' +
          '<div class="col-sm-4">' +
            '<label class="form-label small mb-1">النوع</label>' +
            '<select class="form-select js-row-kind">' +
              '<option value="blood"' + (r.kind === 'blood' ? ' selected' : '') + (r.kind !== 'blood' && !otherKindHasAvail ? ' disabled' : '') + '>دم كامل</option>' +
              '<option value="plasma"' + (r.kind === 'plasma' ? ' selected' : '') + (r.kind !== 'plasma' && !otherKindHasAvail ? ' disabled' : '') + '>بلازما</option>' +
            '</select>' +
          '</div>' +
          '<div class="col-sm-4">' +
            '<label class="form-label small mb-1">الفصيلة المتوفرة</label>' +
            '<select class="form-select js-row-type" dir="ltr">' + typeOptions + '</select>' +
          '</div>' +
          '<div class="col-sm-4">' +
            '<label class="form-label small mb-1 d-flex justify-content-between"><span>عدد الأكياس</span><span class="text-muted">المتاح: ' + maxStock + '</span></label>' +
            '<div class="wd-stepper w-100 justify-content-between">' +
              '<button type="button" class="js-qty-plus" aria-label="زيادة"' + (r.bags >= maxAllowed ? ' disabled' : '') + '><i class="bi bi-plus-lg"></i></button>' +
              '<input type="text" class="js-qty-val flex-grow-1" value="' + r.bags + '" readonly aria-label="عدد الأكياس">' +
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
        ? 'توفير ' + formatDonorsCount(totalDonors) + ' (' + t.donorDesc + ')'
        : 'بدون متبرعين';

      var perBagHint = totalBags > 1
        ? '<div class="small text-muted mt-1">(' + t.pricePerBag.toLocaleString('ar-EG') + ' ج.م' +
          (t.donorsPerBag > 0 ? ' + ' + formatDonorsCount(t.donorsPerBag) : '') + ' لكل كيس × ' + totalBags + ' أكياس)</div>'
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
          '<span class="wd-chip red ms-1">' + KIND_TXT[it.kind] + ' · <span class="ltr">' + it.type + '</span></span>' +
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

    var bloodCount = state.rows.filter(function (r) { return r.kind === 'blood'; }).reduce(function (s, r) { return s + r.bags; }, 0);
    var plasmaCount = state.rows.filter(function (r) { return r.kind === 'plasma'; }).reduce(function (s, r) { return s + r.bags; }, 0);
    var parts = [];
    if (bloodCount) parts.push(bloodCount + ' دم');
    if (plasmaCount) parts.push(plasmaCount + ' بلازما');

    $('#orderTotalChip').html('<i class="bi bi-box-seam"></i> ' + totalBags + (totalBags === 1 ? ' كيس' : ' أكياس'));

    var itemsHtml = state.rows.map(function (r) {
      return '<div class="wd-summary-row">' +
        '<span><span class="wd-chip red">' + KIND_TXT[r.kind] + ' · <span class="ltr">' + r.type + '</span></span></span>' +
        '<span class="fw-800">' + r.bags + (r.bags === 1 ? ' كيس' : ' أكياس') + '</span>' +
      '</div>';
    }).join('');
    $('#summaryItems').html(itemsHtml);

    $('#summaryBags').text(totalBags + (totalBags === 1 ? ' كيس' : ' أكياس'));
    $('#summaryKindsNote').text(parts.join(' · '));
    $('#summaryPrice').text(totalPrice.toLocaleString('ar-EG') + ' ج.م');
    $('#summaryTierName').text(tier.title);
    $('#summaryDonors').text(totalDonors > 0 ? totalDonors : '0');
    $('#summaryDonorScope').text(totalDonors > 0 ? formatDonorsCount(totalDonors) + ' (' + tier.donorDesc + ')' : 'لا يلزم اصطحاب متبرعين');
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
      wdToast('لا توجد فصائل إضافية متاحة من هذا النوع في البنك', 'info');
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
    var maxAllowed = Math.min(stockOf(row.kind, row.type), 10);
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
    wdToast('تمت إضافة صف جديد لاختيار منتج إضافي من نفس البنك', 'info');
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

    // Validate required document uploads
    if (!state.docs.letter) {
      $('#docLetterBox').addClass('is-invalid');
      $('#docLetterErr').removeClass('d-none');
      valid = false;
    }
    if (!state.docs.id) {
      $('#docIdBox').addClass('is-invalid');
      $('#docIdErr').removeClass('d-none');
      valid = false;
    }

    // Validate contact fields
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
        wdToast('تغيّر الرصيد المتاح لـ ' + KIND_TXT[r.kind] + ' ' + r.type + ' (المتاح الآن ' + liveQty + ')', 'error');
        renderOrderRows();
        return;
      }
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
      patient: $.trim($('#patientName').val()),
      phone: $('#patientPhone').val(),
      hospital: $.trim($('#patientNotes').val()),
      items: items,
      // Keep top-level kind/type/bags for backwards compatibility with dashboard
      kind: items[0].kind,
      type: items[0].type,
      bags: totalBags,
      option: tier.id,
      tierTitle: tier.title,
      donorsRequired: totalDonors,
      donorScope: tier.donorDesc,
      total: totalPrice,
      docsUploaded: {
        letter: state.docs.letter.name,
        letterDataUrl: state.docs.letter.dataUrl,
        id: state.docs.id.name,
        idDataUrl: state.docs.id.dataUrl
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
      return '<span class="wd-chip red"><i class="bi bi-droplet-fill"></i> ' + KIND_TXT[it.kind] + ' · <span class="ltr">' + it.type + '</span> (' + it.bags + ' كيس)</span>';
    }).join(''));
    $('#confBags').text(totalBags + ' كيس');
    $('#confPrice').text(totalPrice.toLocaleString('ar-EG') + ' ج.م');
    $('#confDonors').text(totalDonors > 0 ? totalDonors + ' متبرع' : '0');
    $('#confTierNote').html(
      '<i class="bi bi-info-circle-fill text-wd ms-1"></i> ' +
      'النظام المختار: <b>' + WD.esc(tier.title) + '</b> — ' +
      (totalDonors > 0 ? 'يرجى اصطحاب <b>' + formatDonorsCount(totalDonors) + ' (' + tier.donorDesc + ')</b> عند التوجه للمستشفى.' : 'لا يلزم اصطحاب متبرعين.')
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
  bindUpload('#docLetterBox', '#docLetterInput', '#docLetterErr', 'letter');
  bindUpload('#docIdBox', '#docIdInput', '#docIdErr', 'id');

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
          '<a href="index.html" class="btn btn-wd mt-3">العودة للبحث عن بنك دم آخر</a>' +
        '</div>'
      );
      return;
    }
  }

  renderOrderRows();
});
