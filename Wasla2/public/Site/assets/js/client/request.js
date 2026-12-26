/* =========================================================
   وصلة دم | Uber-like Broadcast Request & Live Offers logic
   - Create view (no ?id=): one request sent to all matching banks
   - Track view (?id=REQ-xxxxx): live offers + tier choice + confirm
   ========================================================= */
$(function () {
  'use strict';

  var params = new URLSearchParams(window.location.search);
  var reqId = params.get('id');
  var rowUid = 0;

  if (reqId) {
    // Suppress duplicate generic nav toast on the tracking page itself
    window.WD_SKIP_NAV_NOTIF = true;
    initTrackView(reqId);
  } else {
    initCreateView();
  }

  /* =========================================================
     VIEW 1: Create Broadcast Request
     ========================================================= */
  function initCreateView() {
    var patient = WD.currentPatient();
    var qKind = WD.isKind(params.get('kind')) ? params.get('kind') : 'blood';
    var qType = WD.TYPES.indexOf(params.get('type')) !== -1 ? params.get('type') : ((patient && patient.bloodType) || 'A+');
    var qGov = params.get('gov') || (patient && patient.gov) || '';

    var state = {
      rows: [{ uid: ++rowUid, kind: qKind, type: qType, bags: 1 }],
      gov: qGov,
      loc: null
    };

    WD.GOV_INFO.forEach(function (g) {
      $('#reqGov').append($('<option>').val(g.name).text(WD.govLabel(g.name)));
    });
    if (state.gov) $('#reqGov').val(state.gov);

    var letterUpload = WDUI.bindUpload({ box: '#reqLetterBox', input: '#reqLetterInput', err: '#reqLetterErr' });
    var idUpload = WDUI.bindUpload({ box: '#reqIdBox', input: '#reqIdInput', err: '#reqIdErr' });

    // Patient auto-fill
    if (patient) {
      var chronicHtml = '';
      if (patient.chronic && patient.chronic.length) {
        chronicHtml = ' · <span class="text-success">' +
          patient.chronic.map(function (cid) {
            return WD.esc(cid === 'other' && patient.chronicOther ? patient.chronicOther : WD.chronicLabel(cid));
          }).join('، ') + '</span>';
      }
      $('#reqPatientStrip').html(
        '<div class="wd-patient-strip">' +
          '<span class="ic"><i class="bi bi-person-check-fill"></i></span>' +
          '<div class="flex-grow-1">' +
            '<div>مرحباً ' + WD.esc(patient.name) + ' — تم ملء بياناتك ومستنداتك المحفوظة تلقائياً' + chronicHtml + '</div>' +
            '<small class="text-muted fw-semibold">تم استخدام المحافظة ورقم التواصل وصورة البطاقة المحفوظة إن وجدت.</small>' +
          '</div>' +
          '<a href="account.html" class="btn btn-sm btn-outline-success">إدارة حسابي</a>' +
        '</div>'
      );
      $('#reqPatientName').val(patient.name || '');
      $('#reqPatientPhone').val(patient.phone || '');
      if (patient.hospital) $('#reqHospital').val(patient.hospital);
      if (patient.idDoc && patient.idDoc.docId) {
        var idUrl = WD.docUrl(patient.idDoc.docId);
        if (idUrl) idUpload.setSaved({ name: patient.idDoc.name, dataUrl: idUrl, docId: patient.idDoc.docId }, 'محفوظة في حسابك — بدون رفع متكرر');
      }
      if (patient.reportDoc && patient.reportDoc.docId) {
        var repUrl = WD.docUrl(patient.reportDoc.docId);
        if (repUrl) letterUpload.setSaved({ name: patient.reportDoc.name, dataUrl: repUrl, docId: patient.reportDoc.docId }, 'التقرير الطبي المحفوظ في حسابك');
      }
    } else {
      $('#reqPatientStrip').html(
        '<div class="wd-patient-strip guest">' +
          '<span class="ic"><i class="bi bi-person-plus-fill"></i></span>' +
          '<div class="flex-grow-1">' +
            '<div>يمكنك إرسال الطلب مباشرة بدون تسجيل دخول</div>' +
            '<small class="text-muted fw-semibold">التسجيل اختياري لحفظ بياناتك وصورة البطاقة للمرات القادمة ومتابعة كل طلباتك.</small>' +
          '</div>' +
          '<a href="account.html" class="btn btn-sm btn-wd-outline">تسجيل / دخول</a>' +
        '</div>'
      );
    }

    function isPairUsed(kind, type, excludeUid) {
      return state.rows.some(function (r) {
        return r.uid !== excludeUid && r.kind === kind && r.type === type;
      });
    }

    function findRow(uid) {
      return state.rows.filter(function (r) { return r.uid === uid; })[0];
    }

    function countBanksWithItem(kind, type, bags) {
      return WD.getBanks().filter(function (b) {
        return WD.stockOf(b, kind, type) >= bags;
      }).length;
    }

    function renderRows() {
      var html = state.rows.map(function (r, idx) {
        var prod = WD.product(r.kind);
        var availCount = countBanksWithItem(r.kind, r.type, r.bags);
        var kindOpts = WDUI.productOptions(r.kind);
        var typeOpts = WD.TYPES.map(function (t) {
          var used = isPairUsed(r.kind, t, r.uid);
          return '<option value="' + t + '"' + (t === r.type ? ' selected' : '') + (used ? ' disabled' : '') + '>\u200E' + t + '\u200E</option>';
        }).join('');

        return '<div class="wd-order-row" data-uid="' + r.uid + '">' +
          '<div class="d-flex justify-content-between align-items-center mb-2">' +
            '<span class="small fw-800 text-wd"><i class="bi ' + prod.icon + ' ms-1"></i> بند #' + (idx + 1) + '</span>' +
            (state.rows.length > 1
              ? '<button type="button" class="btn btn-sm btn-outline-danger border-0 js-remove-row" title="حذف"><i class="bi bi-trash ms-1"></i> حذف</button>'
              : '<span class="small text-muted">المطلوب الأساسي</span>') +
          '</div>' +
          '<div class="row g-2 align-items-end">' +
            '<div class="col-sm-5">' +
              '<label class="form-label small mb-1">النوع / المشتق</label>' +
              '<select class="form-select js-row-kind">' + kindOpts + '</select>' +
            '</div>' +
            '<div class="col-sm-3">' +
              '<label class="form-label small mb-1">الفصيلة</label>' +
              '<select class="form-select js-row-type">' + typeOpts + '</select>' +
            '</div>' +
            '<div class="col-sm-4">' +
              '<label class="form-label small mb-1">عدد ال' + WD.esc(prod.unit) + '</label>' +
              '<div class="wd-stepper w-100 justify-content-between">' +
                '<button type="button" class="js-qty-plus" aria-label="زيادة"' + (r.bags >= 20 ? ' disabled' : '') + '><i class="bi bi-plus-lg"></i></button>' +
                '<input type="text" class="js-qty-val flex-grow-1" value="' + r.bags + '" readonly aria-label="العدد">' +
                '<button type="button" class="js-qty-minus" aria-label="نقصان"' + (r.bags <= 1 ? ' disabled' : '') + '><i class="bi bi-dash-lg"></i></button>' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<div class="small mt-2 ' + (availCount ? 'text-success' : 'text-muted') + ' fw-semibold">' +
            '<i class="bi ' + (availCount ? 'bi-check-circle-fill' : 'bi-info-circle') + ' ms-1"></i>' +
            (availCount ? 'متوفر حالياً في ' + availCount + ' بنك دم على مستوى الجمهورية' : 'غير متوفر حالياً بهذه الكمية — سيظل الطلب مفتوحاً لأي بنك يضيف رصيداً') +
          '</div>' +
        '</div>';
      }).join('');
      $('#reqOrderRows').html(html);
      updateSummaryAndEligibility();
    }

    function updateSummaryAndEligibility() {
      var items = state.rows.map(function (r) { return { kind: r.kind, type: r.type, bags: r.bags }; });
      var totalBags = WD.itemsBags(items);
      var byKind = {};
      items.forEach(function (it) { byKind[it.kind] = (byKind[it.kind] || 0) + it.bags; });
      var parts = WD.KIND_IDS.filter(function (k) { return byKind[k]; }).map(function (k) {
        return byKind[k] + ' ' + WD.kindShort(k);
      });

      $('#reqTotalChip').html('<i class="bi bi-box-seam"></i> ' + totalBags + (totalBags === 1 ? ' وحدة / كيس' : ' وحدات / أكياس'));
      $('#reqSummaryBags').text(totalBags);
      $('#reqSummaryKinds').text(parts.join(' · '));
      $('#reqSummaryItems').html(items.map(function (it) {
        var prod = WD.product(it.kind);
        return '<div class="wd-summary-row">' +
          '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span></span>' +
          '<span class="fw-800">' + it.bags + ' ' + WD.esc(prod.unit) + '</span>' +
        '</div>';
      }).join(''));

      if (!state.gov) {
        $('#reqSummaryBanks').text('—');
        $('#reqEligibleBox').html(
          '<div class="d-flex align-items-center gap-2 text-muted fw-bold small">' +
            '<i class="bi bi-geo-alt fs-5"></i><span>اختر المحافظة لحساب عدد بنوك الدم التي سيصلها طلبك فوراً.</span>' +
          '</div>'
        );
        return;
      }

      var elig = WD.eligibleBanks({ gov: state.gov, loc: state.loc, items: items });
      $('#reqSummaryBanks').text(elig.length);
      if (elig.length > 0) {
        $('#reqEligibleBox').html(
          '<div class="d-flex align-items-start gap-2 text-success">' +
            '<i class="bi bi-broadcast fs-5 mt-1"></i>' +
            '<div>' +
              '<div class="fw-800">سيصل إشعار فوري الآن إلى ' + elig.length + ' بنك دم</div>' +
              '<small class="text-muted fw-semibold">' + WD.esc(elig.slice(0, 4).map(function (b) { return b.name; }).join('، ')) + (elig.length > 4 ? ' وغيرها' : '') + '</small>' +
            '</div>' +
          '</div>'
        );
      } else {
        $('#reqEligibleBox').html(
          '<div class="d-flex align-items-start gap-2 text-warning">' +
            '<i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>' +
            '<div>' +
              '<div class="fw-800 text-dark">لا يوجد بنك دم مطابق للنطاق والرصيد حالياً</div>' +
              '<small class="text-muted fw-semibold">يمكنك إرسال الطلب رغم ذلك — سيبقى مفتوحاً ويظهر لأي بنك يغطي نطاقك فور توفر الرصيد.</small>' +
            '</div>' +
          '</div>'
        );
      }
    }

    function nextFreePair() {
      for (var i = 0; i < WD.KIND_IDS.length; i++) {
        for (var j = 0; j < WD.TYPES.length; j++) {
          if (!isPairUsed(WD.KIND_IDS[i], WD.TYPES[j], null)) {
            return { kind: WD.KIND_IDS[i], type: WD.TYPES[j] };
          }
        }
      }
      return null;
    }

    $('#reqOrderRows').on('change', '.js-row-kind', function () {
      var uid = +$(this).closest('.wd-order-row').data('uid');
      var row = findRow(uid);
      var newKind = this.value;
      if (isPairUsed(newKind, row.type, uid)) {
        var freeType = WD.TYPES.filter(function (t) { return !isPairUsed(newKind, t, uid); })[0];
        if (!freeType) { wdToast('كل فصائل هذا المشتق مضافة بالفعل', 'info'); renderRows(); return; }
        row.type = freeType;
      }
      row.kind = newKind;
      renderRows();
    });

    $('#reqOrderRows').on('change', '.js-row-type', function () {
      var uid = +$(this).closest('.wd-order-row').data('uid');
      var row = findRow(uid);
      if (isPairUsed(row.kind, this.value, uid)) {
        wdToast('هذا المشتق والفصيلة مضاف بالفعل', 'info');
        renderRows();
        return;
      }
      row.type = this.value;
      renderRows();
    });

    $('#reqOrderRows').on('click', '.js-qty-plus', function () {
      var row = findRow(+$(this).closest('.wd-order-row').data('uid'));
      if (row && row.bags < 20) { row.bags++; renderRows(); }
    });

    $('#reqOrderRows').on('click', '.js-qty-minus', function () {
      var row = findRow(+$(this).closest('.wd-order-row').data('uid'));
      if (row && row.bags > 1) { row.bags--; renderRows(); }
    });

    $('#reqOrderRows').on('click', '.js-remove-row', function () {
      var uid = +$(this).closest('.wd-order-row').data('uid');
      if (state.rows.length <= 1) return;
      state.rows = state.rows.filter(function (r) { return r.uid !== uid; });
      renderRows();
    });

    $('#reqAddRowBtn').on('click', function () {
      var next = nextFreePair();
      if (!next) { wdToast('تم إضافة جميع التوليفات المتاحة', 'info'); return; }
      state.rows.push({ uid: ++rowUid, kind: next.kind, type: next.type, bags: 1 });
      renderRows();
    });

    $('#reqGov').on('change', function () {
      state.gov = this.value;
      $(this).removeClass('is-invalid');
      updateSummaryAndEligibility();
    });

    $('#reqGpsBtn').on('click', function () {
      var $btn = $(this);
      if (!navigator.geolocation) {
        wdToast('المتصفح لا يدعم تحديد الموقع الجغرافي', 'error');
        return;
      }
      $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm ms-1"></span> جارٍ تحديد موقعك...');
      navigator.geolocation.getCurrentPosition(function (pos) {
        state.loc = { lat: pos.coords.latitude, lng: pos.coords.longitude, label: 'موقعك الحالي', source: 'gps' };
        $btn.prop('disabled', false).html('<i class="bi bi-check2-circle ms-1"></i> تم تحديد الموقع');
        $('#reqLocStatus').html('<i class="bi bi-geo-alt-fill text-success"></i> تم التفعيل (' + pos.coords.latitude.toFixed(3) + ', ' + pos.coords.longitude.toFixed(3) + ')');
        updateSummaryAndEligibility();
        wdToast('تم تحديد موقعك بدقة لتحسين مطابقة المستشفيات ذات النطاق بالكيلومتر');
      }, function () {
        $btn.prop('disabled', false).html('<i class="bi bi-geo-alt-fill ms-1"></i> استخدام موقعي الحالي (GPS)');
        wdToast('تعذر تحديد موقعك — سيتم الاعتماد على مركز المحافظة المختارة', 'info');
      }, { timeout: 8000, maximumAge: 300000 });
    });

    $('#reqPatientPhone').on('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });

    $('#requestForm').on('submit', function (e) {
      e.preventDefault();
      var valid = true;
      var letterDoc = letterUpload.get();
      var idDoc = idUpload.get();

      if (!letterDoc) { $('#reqLetterBox').addClass('is-invalid'); $('#reqLetterErr').removeClass('d-none'); valid = false; }
      if (!idDoc) { $('#reqIdBox').addClass('is-invalid'); $('#reqIdErr').removeClass('d-none'); valid = false; }
      $(this).addClass('was-validated');
      if (!this.checkValidity()) valid = false;

      if (!valid) {
        wdToast('برجاء استكمال المحافظة والمستندات وبيانات التواصل قبل إرسال الطلب', 'error');
        var $firstInvalid = $('.is-invalid, :invalid').first();
        if ($firstInvalid.length) $('html, body').animate({ scrollTop: $firstInvalid.offset().top - 110 }, 350);
        return;
      }

      var savedLetter = WDUI.storeDoc(letterDoc);
      var savedId = WDUI.storeDoc(idDoc);
      var curPatient = WD.currentPatient();
      if (curPatient && (!curPatient.idDoc || !curPatient.idDoc.docId) && savedId.docId) {
        WD.setPatientDoc(curPatient.id, 'idDoc', { name: savedId.name, docId: savedId.docId });
      }

      var res = WD.createRequest({
        patientId: curPatient ? curPatient.id : null,
        patient: $.trim($('#reqPatientName').val()),
        phone: $('#reqPatientPhone').val(),
        hospital: $.trim($('#reqHospital').val()),
        gov: state.gov,
        loc: state.loc,
        urgency: $('input[name="urgency"]:checked').val() || 'normal',
        items: state.rows.map(function (r) { return { kind: r.kind, type: r.type, bags: r.bags }; }),
        docs: {
          letter: savedLetter.name,
          letterDocId: savedLetter.docId,
          id: savedId.name,
          idDocId: savedId.docId
        }
      });

      wdToast('تم إرسال طلبك بنجاح إلى ' + res.eligible.length + ' بنك دم!');
      window.location.href = 'request.html?id=' + encodeURIComponent(res.request.id);
    });

    renderRows();
    window.addEventListener('storage', function (e) {
      if (e.key === WD.STORE_KEY) renderRows();
    });
  }

  /* =========================================================
     VIEW 2: Live Request Tracking & Offers
     ========================================================= */
  function initTrackView(id) {
    $('#createRequestView').addClass('d-none');
    $('#reqNewBtn').removeClass('d-none');

    var selectedTiersByBank = {}; // { [bankId]: { [itemIdx]: tierId } }
    var knownOfferIds = {};
    var currentOffersMap = {};

    function snapshotOffers(req) {
      (req.offers || []).forEach(function (o) {
        if (o.status === 'pending') knownOfferIds[o.bankId + '_' + o.at] = true;
      });
    }

    function normalizedItemOffers(req, offer) {
      if (offer.itemOffers && offer.itemOffers.length) return offer.itemOffers;
      return (req.items || []).map(function (it) {
        var matchedTerm = (offer.itemTerms || []).filter(function (x) { return x.kind === it.kind && x.type === it.type; })[0];
        return {
          kind: it.kind,
          type: it.type,
          bags: it.bags,
          tiers: offer.tiers || [],
          presetName: matchedTerm ? matchedTerm.presetName : '',
          termText: (matchedTerm && matchedTerm.termText) || offer.termsText || ''
        };
      });
    }

    function calcOfferSummary(req, offer, bankId) {
      var ios = normalizedItemOffers(req, offer);
      var map = selectedTiersByBank[bankId] || {};
      var resolved = ios.map(function (io, idx) {
        var tier = (io.tiers || []).filter(function (t) { return t.id === map[idx]; })[0] || (io.tiers || [])[0];
        var unitPrice = tier ? (tier.pricePerBag || 0) : 0;
        var donorsPerBag = tier ? (tier.donorsPerBag || 0) : 0;
        return {
          kind: io.kind,
          type: io.type,
          bags: io.bags,
          subtotal: unitPrice * io.bags,
          donorsRequired: donorsPerBag * io.bags,
          donorScope: tier ? tier.donorScope : 'none'
        };
      });
      var totalPrice = resolved.reduce(function (s, it) { return s + it.subtotal; }, 0);
      var groups = WD.groupDonorsFromItems(resolved);
      return { totalPrice: totalPrice, donorSummary: WD.formatDonorGroups(groups) };
    }

    function renderTrack() {
      var req = WD.getRequest(id);
      if (!req) {
        $('#trackRequestView').addClass('d-none');
        $('#notFoundView').removeClass('d-none');
        $('#reqHeroTitle').text('الطلب غير موجود');
        $('#reqHeroSub').text('يمكنك إنشاء طلب جديد أو متابعة أحد طلباتك السابقة');
        var mine = WD.getMyRequests();
        if (mine.length) {
          $('#myRecentRequestsWrap').removeClass('d-none').html(
            '<div class="wd-panel"><h3 class="wd-panel-title mb-3">طلباتك المحفوظة على هذا الجهاز</h3>' +
            '<div class="d-flex flex-column gap-2">' + mine.map(function (r) {
              return '<a href="request.html?id=' + encodeURIComponent(r.id) + '" class="d-flex justify-content-between align-items-center p-3 rounded-4 border bg-light text-decoration-none text-dark">' +
                '<div><b class="ltr">' + WD.esc(r.id) + '</b> · ' + WD.esc(WD.itemsText(r.items)) + '</div>' +
                '<span class="wd-status ' + r.status + '">' + statusLabel(r.status) + '</span>' +
              '</a>';
            }).join('') + '</div></div>'
          );
        }
        return;
      }

      WD.markNotifsRead('req:' + req.id);
      if (window.WDUI && WDUI.refreshPatientNav) WDUI.refreshPatientNav();

      $('#notFoundView').addClass('d-none');
      $('#trackRequestView').removeClass('d-none');
      $('#reqHeroBadge').html('<i class="bi bi-broadcast ms-1"></i> متابعة الطلب المباشرة');
      $('#reqHeroTitle').text('الطلب ' + req.id);
      $('#reqHeroSub').text('حالة الطلب الآن: ' + statusLabel(req.status));

      var eligCount = WD.eligibleBanks(req).length;
      var notifiedCount = (req.notifiedBankIds || []).length;

      var itemsChips = (req.items || []).map(function (it) {
        var prod = WD.product(it.kind);
        return '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>';
      }).join(' ');

      $('#trackMetaCard').html(
        '<div class="d-flex flex-wrap justify-content-between align-items-start gap-3">' +
          '<div>' +
            '<div class="d-flex flex-wrap align-items-center gap-2 mb-2">' +
              '<span class="wd-code fs-6 py-1 px-2">' + WD.esc(req.id) + '</span>' +
              '<span class="wd-status ' + req.status + '">' + statusLabel(req.status) + '</span>' +
              (req.urgency === 'urgent' ? '<span class="wd-urgent-tag"><i class="bi bi-lightning-charge-fill"></i> عاجل</span>' : '') +
            '</div>' +
            '<div class="d-flex flex-wrap gap-1 mb-2">' + itemsChips + '</div>' +
            '<div class="small text-muted d-flex flex-wrap gap-3 fw-semibold">' +
              '<span><i class="bi bi-geo-alt-fill text-wd ms-1"></i>' + WD.esc(WD.govLabel(req.gov)) + '</span>' +
              '<span><i class="bi bi-clock ms-1"></i>' + WD.timeAgo(req.createdAt) + '</span>' +
              '<span><i class="bi bi-hospital ms-1"></i>أُرسل إلى ' + notifiedCount + ' بنك (مؤهل حالياً: ' + eligCount + ')</span>' +
            '</div>' +
          '</div>' +
          (req.status === 'open'
            ? '<button type="button" class="btn btn-outline-danger btn-sm" id="cancelReqBtn"><i class="bi bi-x-circle ms-1"></i> إلغاء الطلب</button>'
            : '') +
        '</div>'
      );

      if (req.status === 'open') {
        $('#matchedConfirmBox, #cancelledBox').addClass('d-none').empty();
        var pendingOffers = (req.offers || []).filter(function (o) { return o.status === 'pending'; });
        $('#waitingRadarBox').removeClass('d-none');
        if (pendingOffers.length) {
          $('#radarTitle').text('وصلت ' + pendingOffers.length + ' موافقة من بنوك الدم — يمكنك الاختيار الآن');
          $('#radarSub').text('نستمر في استقبال أي موافقات إضافية من بنوك دم أخرى حتى تختار أحد العروض.');
          $('#offersSection').removeClass('d-none');
          $('#offersCountLabel').text(pendingOffers.length + ' عرض متاح للاختيار');
          renderOffers(req, pendingOffers);
        } else {
          $('#radarTitle').text('جارٍ انتظار موافقة بنوك الدم...');
          $('#radarSub').text('تم إشعار ' + (eligCount || notifiedCount) + ' بنك دم متوفر لديه الطلب. ستظهر موافقاتهم هنا تلقائياً فور ردهم.');
          $('#offersSection').addClass('d-none');
          $('#offersGrid').empty();
        }
      } else if (req.status === 'matched') {
        $('#waitingRadarBox, #offersSection, #cancelledBox').addClass('d-none');
        renderMatchedConfirm(req);
      } else {
        $('#waitingRadarBox, #offersSection, #matchedConfirmBox').addClass('d-none');
        $('#cancelledBox').removeClass('d-none').html(
          '<div class="wd-empty">' +
            '<div class="ic"><i class="bi bi-x-circle"></i></div>' +
            '<h2 class="h5 fw-800">تم إلغاء هذا الطلب</h2>' +
            '<p class="text-muted">يمكنك إنشاء طلب جديد في أي وقت أو البحث مباشرة عن بنك دم.</p>' +
            '<div class="d-flex justify-content-center gap-2">' +
              '<a href="request.html" class="btn btn-wd">طلب جديد لكل البنوك</a>' +
              '<a href="index.html" class="btn btn-wd-outline">العودة للبحث</a>' +
            '</div>' +
          '</div>'
        );
      }
    }

    function statusLabel(st) {
      return { open: 'بانتظار موافقة البنوك', matched: 'تم اختيار بنك الدم', cancelled: 'ملغي' }[st] || st;
    }

    function renderOffers(req, offers) {
      currentOffersMap = {};
      var sorted = offers.slice().sort(function (a, b) {
        return (a.distKm || 999) - (b.distKm || 999);
      });
      var nearestId = sorted[0] ? sorted[0].bankId : null;

      var html = sorted.map(function (offer) {
        var bank = WD.getBank(offer.bankId);
        if (!bank) return '';
        currentOffersMap[bank.id] = offer;
        var isNearest = sorted.length > 1 && offer.bankId === nearestId;
        var ios = normalizedItemOffers(req, offer);

        if (!selectedTiersByBank[bank.id]) selectedTiersByBank[bank.id] = {};
        ios.forEach(function (io, idx) {
          var cur = selectedTiersByBank[bank.id][idx];
          if (!(io.tiers || []).some(function (t) { return t.id === cur; })) {
            selectedTiersByBank[bank.id][idx] = io.tiers[0] ? io.tiers[0].id : '';
          }
        });

        var itemsBlocksHtml = ios.map(function (io, itemIdx) {
          var prod = WD.product(io.kind);
          var activeId = selectedTiersByBank[bank.id][itemIdx];
          var tiersHtml = (io.tiers || []).map(function (t) {
            var checked = t.id === activeId;
            var subPrice = (t.pricePerBag || 0) * io.bags;
            var rid = 'ot_' + bank.id + '_' + itemIdx + '_' + t.id;
            return '<div>' +
              '<input type="radio" class="btn-check js-offer-item-tier" name="tier_' + bank.id + '_' + itemIdx + '" data-bank="' + bank.id + '" data-item-idx="' + itemIdx + '" id="' + rid + '" value="' + WD.esc(t.id) + '"' + (checked ? ' checked' : '') + '>' +
              '<label class="wd-mini-tier" for="' + rid + '">' +
                '<div class="mt-top">' +
                  '<span class="mt-title">' + WD.esc(t.title) + '</span>' +
                  '<span class="mt-price">' + subPrice.toLocaleString('ar-EG') + ' ج.م</span>' +
                '</div>' +
                '<div class="mt-donor"><i class="bi bi-people-fill text-wd"></i><span>' + WD.esc(WD.formatDonorReq(t, io.bags)) + '</span></div>' +
              '</label>' +
            '</div>';
          }).join('');

          return '<div class="wd-offer-item-box">' +
            '<div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">' +
              '<span class="wd-chip red"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.label) + ' · <span class="ltr">' + io.type + '</span> ×' + io.bags + '</span>' +
              (ios.length > 1 ? '<small class="text-muted fw-bold">بند #' + (itemIdx + 1) + '</small>' : '') +
            '</div>' +
            '<div class="wd-item-tiers-grid">' + tiersHtml + '</div>' +
            (io.termText ? '<div class="wd-item-term-note"><i class="bi bi-shield-check text-wd flex-shrink-0 mt-1"></i><span>' + WD.esc(io.termText) + '</span></div>' : '') +
          '</div>';
        }).join('');

        var summary = calcOfferSummary(req, offer, bank.id);
        var etaTxt = offer.etaMin > 0 ? 'تجهيز خلال ' + offer.etaMin + ' دقيقة' : 'جاهز للاستلام فوراً';

        return '<div class="col-lg-6">' +
          '<article class="wd-offer-card ' + (isNearest ? 'is-best' : '') + '" data-bank-card="' + bank.id + '">' +
            '<div class="d-flex justify-content-between align-items-start gap-2 mb-2">' +
              '<div>' +
                '<div class="d-flex flex-wrap gap-1 mb-1">' +
                  '<span class="wd-badge-kind">' + WD.esc(WD.KIND_LABELS[bank.kind] || 'بنك دم') + '</span>' +
                  (isNearest ? '<span class="wd-badge-kind bg-success-subtle text-success border-0"><i class="bi bi-lightning-charge-fill"></i> الأقرب إليك</span>' : '') +
                  '<span class="wd-badge-kind bg-wd-soft text-wd border-0"><i class="bi bi-clock-fill"></i> ' + etaTxt + '</span>' +
                '</div>' +
                '<h3 class="h6 fw-900 mb-1">' + WD.esc(bank.name) + (bank.verified ? ' <i class="bi bi-patch-check-fill wd-verified"></i>' : '') + '</h3>' +
                '<div class="small text-muted fw-semibold d-flex flex-wrap gap-2">' +
                  '<span><i class="bi bi-geo-alt-fill text-wd ms-1"></i>' + WD.esc(bank.gov) + ' — ' + WD.esc(bank.address) + '</span>' +
                  '<span><i class="bi bi-signpost-2-fill text-wd ms-1"></i>' + WD.formatDistance(offer.distKm || 0) + '</span>' +
                '</div>' +
              '</div>' +
            '</div>' +
            (offer.note ? '<div class="p-2 px-3 rounded-3 bg-wd-soft small fw-bold mb-3"><i class="bi bi-chat-dots-fill text-wd ms-1"></i> ' + WD.esc(offer.note) + '</div>' : '') +
            '<div class="small fw-800 text-muted mb-2">اختر نظام القبول لكل مشتق:</div>' +
            '<div class="d-flex flex-column gap-2 mb-3">' + itemsBlocksHtml + '</div>' +
            '<div class="wd-offer-total-bar mb-3">' +
              '<div><small class="text-muted fw-bold d-block">الإجمالي المختار</small><span class="small fw-bold js-offer-donors">' + WD.esc(summary.donorSummary) + '</span></div>' +
              '<div class="fs-5 fw-900 text-wd js-offer-total">' + summary.totalPrice.toLocaleString('ar-EG') + ' ج.م</div>' +
            '</div>' +
            '<div class="d-flex gap-2">' +
              '<button type="button" class="btn btn-wd flex-grow-1 js-accept-offer" data-bank="' + bank.id + '">' +
                '<i class="bi bi-check2-circle ms-1"></i> اختيار هذا البنك وتأكيد الحجز' +
              '</button>' +
              '<a class="btn btn-wd-light wd-icon-btn" href="tel:' + bank.phone + '" title="اتصال"><i class="bi bi-telephone-fill"></i></a>' +
              '<a class="btn btn-wd-light wd-icon-btn" target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + bank.lat + ',' + bank.lng + '" title="الخريطة"><i class="bi bi-map-fill"></i></a>' +
            '</div>' +
          '</article>' +
        '</div>';
      }).join('');

      $('#offersGrid').html(html);
    }

    function renderMatchedConfirm(req) {
      var sel = req.selected || {};
      var bank = WD.getBank(sel.bankId);
      var booking = sel.bookingCode ? WD.getBooking(sel.bookingCode) : null;
      var itemsArr = (booking && booking.items && booking.items.length) ? booking.items : (req.items || []);
      var itemsHtml = itemsArr.map(function (it) {
        var prod = WD.product(it.kind);
        return '<div class="w-100 p-2 px-3 rounded-3 bg-white border d-flex flex-wrap justify-content-between align-items-center gap-2 small">' +
          '<div><span class="wd-chip red ms-1"><i class="bi ' + prod.icon + '"></i> ' + WD.esc(prod.short) + ' · <span class="ltr">' + it.type + '</span> ×' + it.bags + '</span>' +
          (it.tierTitle ? '<span class="text-muted fw-bold">' + WD.esc(it.tierTitle) + '</span>' : '') + '</div>' +
          (it.subtotal != null ? '<div class="fw-800 text-wd">' + it.subtotal.toLocaleString('ar-EG') + ' ج.م' + (it.donorsRequired ? ' · ' + WD.formatDonorsCount(it.donorsRequired) : '') + '</div>' : '') +
        '</div>';
      }).join('');

      var donorSummary = (booking && booking.donorGroups && booking.donorGroups.length)
        ? WD.formatDonorGroups(booking.donorGroups)
        : ((booking && booking.donorsRequired) ? booking.donorsRequired + ' متبرع' : 'بدون متبرعين');

      $('#matchedConfirmBox').removeClass('d-none').html(
        '<div class="row justify-content-center"><div class="col-lg-8">' +
          '<div class="wd-confirm-card text-center">' +
            '<div class="wd-success-ic"><i class="bi bi-check-lg"></i></div>' +
            '<span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-bold mb-2">تم اختيار بنك الدم وإشعاره فوراً</span>' +
            '<h2 class="fw-900 mb-2">طلبك الآن في الطلبات الحالية لبنك الدم</h2>' +
            '<p class="text-muted mb-3">تم إرسال إشعار للبنك بقبول عرضه، وحُجزت الكمية باسمك. توجه للبنك بالكود التالي وأصل جواب المستشفى والبطاقة الشخصية.</p>' +
            '<div class="wd-code mb-4">' + WD.esc(sel.bookingCode || req.id) + '</div>' +
            (bank ? '<div class="wd-address-box mb-4">' +
              '<div class="d-flex flex-wrap justify-content-between align-items-start gap-3">' +
                '<div>' +
                  '<div class="small text-muted fw-bold mb-1"><i class="bi bi-hospital-fill text-wd ms-1"></i> بنك الدم المختار</div>' +
                  '<h3 class="h5 fw-800 mb-1">' + WD.esc(bank.name) + '</h3>' +
                  '<div class="fw-bold text-dark mb-1">' + WD.esc(bank.gov + ' — ' + bank.address) + '</div>' +
                  '<div class="small text-muted d-flex flex-wrap gap-3">' +
                    '<span><i class="bi bi-clock-fill text-wd ms-1"></i>' + WD.esc(bank.hours) + '</span>' +
                    '<span><i class="bi bi-telephone-fill text-wd ms-1"></i><span class="ltr">' + WD.esc(bank.phone) + '</span></span>' +
                  '</div>' +
                '</div>' +
                '<div class="d-flex flex-wrap gap-2 no-print">' +
                  '<a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + bank.lat + ',' + bank.lng + '" class="btn btn-wd"><i class="bi bi-geo-alt-fill ms-1"></i> الاتجاهات</a>' +
                  '<a href="tel:' + bank.phone + '" class="btn btn-wd-outline"><i class="bi bi-telephone-fill ms-1"></i> اتصال</a>' +
                '</div>' +
              '</div>' +
            '</div>' : '') +
            '<div class="wd-address-box mb-4">' +
              '<div class="fw-800 mb-2"><i class="bi bi-list-check text-wd ms-1"></i> ملخص الحجز التفصيلي</div>' +
              '<div class="d-flex flex-column gap-2 mb-3">' + itemsHtml + '</div>' +
              (booking ? '<div class="row g-2 text-center">' +
                '<div class="col-4"><div class="p-2 rounded-3 bg-white border"><div class="small text-muted">الوحدات</div><div class="fw-900 fs-5 text-wd">' + booking.bags + '</div></div></div>' +
                '<div class="col-4"><div class="p-2 rounded-3 bg-white border"><div class="small text-muted">الإجمالي</div><div class="fw-900 fs-5 text-wd">' + (booking.total || 0).toLocaleString('ar-EG') + ' ج.م</div></div></div>' +
                '<div class="col-4"><div class="p-2 rounded-3 bg-white border"><div class="small text-muted">المتبرعون</div><div class="fw-900 fs-5 text-wd">' + (booking.donorsRequired || 0) + '</div></div></div>' +
              '</div>' +
              '<div class="small text-muted mt-3"><i class="bi bi-info-circle-fill text-wd ms-1"></i>المتبرعون المطلوبون: <b>' + WD.esc(donorSummary) + '</b></div>' : '') +
            '</div>' +
            '<div class="d-flex flex-wrap justify-content-center gap-2 no-print">' +
              '<button type="button" class="btn btn-wd-outline px-4" onclick="window.print()"><i class="bi bi-printer-fill ms-1"></i> طباعة</button>' +
              '<a href="request.html" class="btn btn-wd-light px-4"><i class="bi bi-plus-circle ms-1"></i> طلب جديد</a>' +
              '<a href="index.html" class="btn btn-wd px-4"><i class="bi bi-house-fill ms-1"></i> الرئيسية</a>' +
            '</div>' +
          '</div>' +
        '</div></div>'
      );
    }

    $('#offersGrid').on('change', '.js-offer-item-tier', function () {
      var bankId = $(this).data('bank');
      var itemIdx = +$(this).data('item-idx');
      if (!selectedTiersByBank[bankId]) selectedTiersByBank[bankId] = {};
      selectedTiersByBank[bankId][itemIdx] = this.value;
      var req = WD.getRequest(id);
      var offer = currentOffersMap[bankId];
      if (req && offer) {
        var summary = calcOfferSummary(req, offer, bankId);
        var $card = $('#offersGrid [data-bank-card="' + bankId + '"]');
        $card.find('.js-offer-total').text(summary.totalPrice.toLocaleString('ar-EG') + ' ج.م');
        $card.find('.js-offer-donors').text(summary.donorSummary);
      }
    });

    $('#offersGrid').on('click', '.js-accept-offer', function () {
      var bankId = $(this).data('bank');
      var bank = WD.getBank(bankId);
      var tierMap = selectedTiersByBank[bankId] || {};
      if (!confirm('تأكيد اختيار «' + (bank ? bank.name : 'بنك الدم') + '» وإرسال إشعار له بتأكيد الحجز؟')) return;
      var res = WD.selectOffer(id, bankId, tierMap);
      if (res.error) { wdToast(res.error, 'error'); renderTrack(); return; }
      wdToast('تم تأكيد اختيار بنك الدم وإشعاره بنجاح!', 'success');
      renderTrack();
      $('html, body').animate({ scrollTop: 0 }, 350);
    });

    $('#trackMetaCard').on('click', '#cancelReqBtn', function () {
      if (!confirm('هل تريد إلغاء هذا الطلب وإيقاف استقبال عروض جديدة؟')) return;
      WD.cancelRequest(id);
      wdToast('تم إلغاء الطلب', 'info');
      renderTrack();
    });

    var initReq = WD.getRequest(id);
    if (initReq) snapshotOffers(initReq);
    renderTrack();

    window.addEventListener('storage', function (e) {
      if (e.key !== WD.REQ_KEY && e.key !== WD.NOTIF_KEY && e.key !== WD.STORE_KEY) return;
      var latest = WD.getRequest(id);
      if (latest && latest.status === 'open') {
        (latest.offers || []).forEach(function (o) {
          var key = o.bankId + '_' + o.at;
          if (o.status === 'pending' && !knownOfferIds[key]) {
            knownOfferIds[key] = true;
            var b = WD.getBank(o.bankId);
            wdToast('وافق ' + (b ? b.name : 'بنك دم') + ' على طلبك!', 'success');
          }
        });
      }
      renderTrack();
    });
  }
});
