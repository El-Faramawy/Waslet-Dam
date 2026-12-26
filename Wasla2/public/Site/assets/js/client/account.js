/* =========================================================
   وصلة دم | Optional Patient Account page logic
   - Guest view: Login / Register (optional) + device requests
   - Member view: Orders & bookings, saved docs (single upload),
     personal data & chronic conditions
   ========================================================= */
$(function () {
  'use strict';

  var STATUS_REQ = { open: 'بانتظار موافقة البنوك', matched: 'تم اختيار بنك الدم', cancelled: 'ملغي' };
  var STATUS_BOOK = { pending: 'قيد الانتظار', accepted: 'تم القبول', done: 'تم التسليم', cancelled: 'ملغي' };

  var patient = WD.currentPatient();
  var idUpload = null;
  var reportUpload = null;
  var initializingDocs = false;

  function fillBloodSelect($sel) {
    WD.TYPES.forEach(function (t) { $sel.append($('<option>').val(t).text('\u200E' + t + '\u200E')); });
  }
  function fillGovSelect($sel) {
    WD.GOV_INFO.forEach(function (g) { $sel.append($('<option>').val(g.name).text(WD.govLabel(g.name))); });
  }

  function renderChronicCheckboxes($wrap, prefix, selectedArr) {
    selectedArr = selectedArr || [];
    $wrap.html(WD.CHRONIC.map(function (c) {
      var id = prefix + '_ch_' + c.id;
      var checked = selectedArr.indexOf(c.id) !== -1;
      return '<div>' +
        '<input type="checkbox" class="btn-check js-chronic-cb" data-prefix="' + prefix + '" id="' + id + '" value="' + c.id + '"' + (checked ? ' checked' : '') + '>' +
        '<label class="wd-check-card" for="' + id + '"><i class="bi bi-heart-pulse"></i><span>' + WD.esc(c.label) + '</span></label>' +
      '</div>';
    }).join(''));
  }

  function renderNeedsCheckboxes($wrap, selectedArr) {
    selectedArr = selectedArr || [];
    $wrap.html(WD.PRODUCTS.map(function (p) {
      var id = 'need_' + p.id;
      var checked = selectedArr.indexOf(p.id) !== -1;
      return '<div>' +
        '<input type="checkbox" class="btn-check js-need-cb" id="' + id + '" value="' + p.id + '"' + (checked ? ' checked' : '') + '>' +
        '<label class="wd-check-card" for="' + id + '"><i class="bi ' + p.icon + '"></i><span>' + WD.esc(p.label) + '</span></label>' +
      '</div>';
    }).join(''));
  }

  function getCheckedValues($wrap) {
    var vals = [];
    $wrap.find('input[type="checkbox"]:checked').each(function () { vals.push(this.value); });
    return vals;
  }

  /* =========================================================
     VIEW A: Guest (Login / Register)
     ========================================================= */
  function initGuest() {
    $('#guestAccountView').removeClass('d-none');
    $('#memberAccountView').addClass('d-none');

    fillBloodSelect($('#regBlood'));
    fillGovSelect($('#regGov'));
    renderChronicCheckboxes($('#regChronicGrid'), 'reg', []);

    $('input[name="authTab"]').on('change', function () {
      var isReg = this.value === 'register';
      $('#pLoginWrap').toggleClass('d-none', isReg);
      $('#pRegisterWrap').toggleClass('d-none', !isReg);
    });

    $('#regChronicGrid').on('change', '.js-chronic-cb', function () {
      var hasOther = $('#reg_ch_other').is(':checked');
      $('#regChronicOther').toggleClass('d-none', !hasOther);
    });

    $('#loginPhone, #regPhone').on('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });

    $('#demoPatientBtn').on('click', function () {
      $('#loginPhone').val('01000000000');
      $('#loginPass').val('123456');
      $('#pLoginError').addClass('d-none');
    });

    $('#pLoginForm').on('submit', function (e) {
      e.preventDefault();
      if (!this.checkValidity()) { $(this).addClass('was-validated'); return; }
      var p = WD.loginPatient($('#loginPhone').val(), $('#loginPass').val());
      if (!p) { $('#pLoginError').removeClass('d-none'); return; }
      wdToast('مرحباً ' + p.name + '!');
      location.reload();
    });

    $('#pRegisterForm').on('submit', function (e) {
      e.preventDefault();
      $('#pRegError').addClass('d-none');
      $(this).addClass('was-validated');
      if (!this.checkValidity()) {
        $('#pRegError').text('برجاء استكمال الحقول المطلوبة بشكل صحيح.').removeClass('d-none');
        return;
      }
      if ($('#regPass').val() !== $('#regPassConfirm').val()) {
        $('#pRegError').text('كلمتا المرور غير متطابقتين.').removeClass('d-none');
        return;
      }
      var res = WD.registerPatient({
        name: $.trim($('#regName').val()),
        phone: $('#regPhone').val(),
        password: $('#regPass').val(),
        bloodType: $('#regBlood').val(),
        gov: $('#regGov').val(),
        hospital: $.trim($('#regHospital').val()),
        chronic: getCheckedValues($('#regChronicGrid')),
        chronicOther: $.trim($('#regChronicOther').val()),
        needs: []
      });
      if (res.error) {
        $('#pRegError').text(res.error).removeClass('d-none');
        return;
      }
      wdToast('تم إنشاء حسابك بنجاح! يمكنك الآن رفع صورة البطاقة مرة واحدة في تبويب المستندات.');
      location.hash = 'docs';
      location.reload();
    });

    // Show guest requests created on this device
    var myReqs = WD.getMyRequests();
    if (myReqs.length) {
      $('#guestRequestsWrap').removeClass('d-none').html(
        '<div class="p-3 rounded-4 border bg-white">' +
          '<div class="fw-800 small mb-2"><i class="bi bi-broadcast text-wd ms-1"></i> طلباتك على هذا الجهاز</div>' +
          '<div class="d-flex flex-column gap-2">' + myReqs.map(function (r) {
            var offers = WD.pendingOffersCount(r);
            return '<a href="request.html?id=' + encodeURIComponent(r.id) + '" class="d-flex justify-content-between align-items-center p-2 px-3 rounded-3 bg-light text-decoration-none text-dark small">' +
              '<div><b class="ltr">' + WD.esc(r.id) + '</b> · ' + WD.esc(WD.itemsText(r.items)) + '</div>' +
              '<span class="wd-status ' + r.status + '">' + (offers && r.status === 'open' ? offers + ' عرض' : (STATUS_REQ[r.status] || r.status)) + '</span>' +
            '</a>';
          }).join('') + '</div>' +
        '</div>'
      );
    }
  }

  /* =========================================================
     VIEW B: Logged-in Patient Account
     ========================================================= */
  function initMember() {
    $('#guestAccountView').addClass('d-none');
    $('#memberAccountView').removeClass('d-none');

    fillBloodSelect($('#profPBlood'));
    fillGovSelect($('#profPGov'));

    function refreshPatient() { patient = WD.currentPatient(); }

    function renderHeader() {
      refreshPatient();
      if (!patient) return;
      $('#accHeaderName').text(patient.name);
      var meta = [
        '<span><i class="bi bi-telephone-fill ms-1"></i><span class="ltr">' + WD.esc(patient.phone) + '</span></span>'
      ];
      if (patient.bloodType) meta.push('<span class="badge bg-white text-wd fw-900 px-2 py-1 ltr">' + WD.esc(patient.bloodType) + '</span>');
      if (patient.gov) meta.push('<span><i class="bi bi-geo-alt-fill ms-1"></i>' + WD.esc(WD.govLabel(patient.gov)) + '</span>');
      if (patient.chronic && patient.chronic.length) {
        patient.chronic.forEach(function (cid) {
          var lbl = cid === 'other' && patient.chronicOther ? patient.chronicOther : WD.chronicLabel(cid);
          meta.push('<span class="badge bg-white bg-opacity-25 text-white fw-bold">' + WD.esc(lbl) + '</span>');
        });
      }
      $('#accHeaderMeta').html(meta.join(''));

      var firstNeed = (patient.needs && patient.needs[0]) || 'blood';
      var qUrl = 'request.html?kind=' + encodeURIComponent(firstNeed) + (patient.bloodType ? '&type=' + encodeURIComponent(patient.bloodType) : '') + (patient.gov ? '&gov=' + encodeURIComponent(patient.gov) : '');
      $('#accQuickReqBtn').attr('href', qUrl);
    }

    function renderOrders() {
      refreshPatient();
      if (!patient) return;

      var reqs = WD.getMyRequests();
      var totalOffers = reqs.reduce(function (s, r) { return s + (r.status === 'open' ? WD.pendingOffersCount(r) : 0); }, 0);
      $('#accOffersBadge').text(totalOffers).toggleClass('d-none', totalOffers === 0);

      if (!reqs.length) {
        $('#accRequestsList').html(
          '<div class="text-center text-muted py-4">' +
            '<i class="bi bi-broadcast fs-2 d-block mb-1 opacity-50"></i>' +
            '<div class="fw-bold mb-1">لا توجد طلبات موحّدة بعد</div>' +
            '<small>أرسل طلباً واحداً ليصل لكل بنوك الدم المتوفر لديها طلبك.</small>' +
          '</div>'
        );
      } else {
        $('#accRequestsList').html(reqs.map(function (r) {
          var offers = r.status === 'open' ? WD.pendingOffersCount(r) : 0;
          return '<a href="request.html?id=' + encodeURIComponent(r.id) + '" class="d-block p-3 rounded-4 border bg-light text-decoration-none text-dark">' +
            '<div class="d-flex justify-content-between align-items-center gap-2 mb-1">' +
              '<b class="ltr text-wd">' + WD.esc(r.id) + '</b>' +
              '<span class="wd-status ' + r.status + '">' + WD.esc(STATUS_REQ[r.status] || r.status) + '</span>' +
            '</div>' +
            '<div class="small fw-bold mb-1">' + WD.esc(WD.itemsText(r.items)) + '</div>' +
            '<div class="d-flex justify-content-between align-items-center small text-muted">' +
              '<span>' + WD.esc(WD.govLabel(r.gov)) + ' · ' + WD.timeAgo(r.createdAt) + '</span>' +
              (offers ? '<span class="badge bg-success rounded-pill">' + offers + ' عرض متاح</span>' : '') +
            '</div>' +
          '</a>';
        }).join(''));
      }

      var books = WD.getPatientBookings(patient);
      if (!books.length) {
        $('#accBookingsList').html(
          '<div class="text-center text-muted py-4">' +
            '<i class="bi bi-calendar2-x fs-2 d-block mb-1 opacity-50"></i>' +
            '<div class="fw-bold mb-1">لا توجد حجوزات حتى الآن</div>' +
            '<small>عند حجزك من بنك دم محدد أو اختيار عرض ستظهر حجوزاتك هنا.</small>' +
          '</div>'
        );
      } else {
        $('#accBookingsList').html(books.map(function (b) {
          var bank = WD.getBank(b.bankId);
          var items = b.items && b.items.length ? b.items : [{ kind: b.kind, type: b.type, bags: b.bags }];
          var rInfo = WD.getRatingInfo(b, 'patient');
          var ratingHtml = '';
          if (rInfo.available) {
            if (rInfo.isRevealed) {
              var rp = [];
              if (rInfo.otherRating) {
                rp.push('<div><small class="fw-bold text-success">تقييم بنك الدم لك:</small> ' + WDUI.starsHtml(rInfo.otherRating.score) +
                  (rInfo.otherRating.comment ? '<div class="small text-muted">' + WD.esc(rInfo.otherRating.comment) + '</div>' : '') + '</div>');
              } else {
                rp.push('<div class="small text-muted">لم يرسل بنك الدم تقييماً</div>');
              }
              if (rInfo.myRating) {
                rp.push('<div class="mt-1"><small class="fw-bold text-muted">تقييمك للبنك:</small> ' + WDUI.starsHtml(rInfo.myRating.score) + '</div>');
              }
              ratingHtml = '<div class="wd-rating-revealed mt-2">' + rp.join('') + '</div>';
            } else if (rInfo.canRate) {
              ratingHtml = '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 pt-2 border-top">' +
                '<button type="button" class="btn btn-sm btn-warning fw-bold js-p-open-rating" data-code="' + WD.esc(b.code) + '" data-bank="' + WD.esc(bank ? bank.name : 'بنك الدم') + '">' +
                  '<i class="bi bi-star-fill ms-1"></i> قيّم بنك الدم' +
                '</button>' +
                '<small class="text-muted"><i class="bi bi-lock-fill ms-1"></i>متبقي ' + WD.esc(WD.formatTimeLeft(rInfo.timeLeftMs)) + '</small>' +
              '</div>';
            } else {
              ratingHtml = '<div class="wd-rating-lock mt-2">' +
                '<i class="bi bi-check-circle-fill text-success ms-1"></i> <b>تم إرسال تقييمك السري</b> — يظهر التقييم المتبادل بعد ' + WD.esc(WD.formatTimeLeft(rInfo.timeLeftMs)) +
              '</div>';
            }
          }
          return '<div class="p-3 rounded-4 border bg-light">' +
            '<div class="d-flex justify-content-between align-items-center gap-2 mb-1">' +
              '<b class="ltr text-wd">' + WD.esc(b.code) + '</b>' +
              '<span class="wd-status ' + b.status + '">' + WD.esc(STATUS_BOOK[b.status] || b.status) + '</span>' +
            '</div>' +
            '<div class="fw-bold small mb-1"><i class="bi bi-hospital text-wd ms-1"></i>' + WD.esc(bank ? bank.name : 'بنك دم') + '</div>' +
            '<div class="small mb-1">' + WD.esc(WD.itemsText(items)) + '</div>' +
            '<div class="d-flex justify-content-between align-items-center small text-muted">' +
              '<span>' + (b.total || 0).toLocaleString('ar-EG') + ' ج.م' + (b.donorsRequired ? ' + ' + b.donorsRequired + ' متبرع' : '') + '</span>' +
              '<span>' + WD.timeAgo(b.createdAt) + '</span>' +
            '</div>' +
            ratingHtml +
          '</div>';
        }).join(''));
      }
    }

    function initDocs() {
      idUpload = WDUI.bindUpload({
        box: '#accIdBox',
        input: '#accIdInput',
        err: '#accIdErr',
        onChange: function (doc) {
          if (initializingDocs) return;
          if (doc && doc.saved) return;
          refreshPatient();
          if (!doc) {
            WD.setPatientDoc(patient.id, 'idDoc', null);
            wdToast('تم حذف صورة البطاقة من حسابك', 'info');
            return;
          }
          var savedId = WD.setPatientDoc(patient.id, 'idDoc', doc);
          if (savedId) {
            wdToast('تم حفظ صورة البطاقة في حسابك — ستظهر تلقائياً في كل طلب قادم');
          } else {
            wdToast('تعذر حفظ الصورة (مساحة التخزين ممتلئة)', 'error');
          }
        }
      });

      reportUpload = WDUI.bindUpload({
        box: '#accReportBox',
        input: '#accReportInput',
        err: '#accReportErr',
        onChange: function (doc) {
          if (initializingDocs) return;
          if (doc && doc.saved) return;
          refreshPatient();
          if (!doc) {
            WD.setPatientDoc(patient.id, 'reportDoc', null);
            wdToast('تم حذف التقرير الطبي من حسابك', 'info');
            return;
          }
          var savedId = WD.setPatientDoc(patient.id, 'reportDoc', doc);
          if (savedId) {
            wdToast('تم حفظ التقرير الطبي في حسابك بنجاح');
          } else {
            wdToast('تعذر حفظ الصورة (مساحة التخزين ممتلئة)', 'error');
          }
        }
      });

      initializingDocs = true;
      if (patient.idDoc && patient.idDoc.docId) {
        var idUrl = WD.docUrl(patient.idDoc.docId);
        if (idUrl) idUpload.setSaved({ name: patient.idDoc.name, dataUrl: idUrl, docId: patient.idDoc.docId }, 'محفوظة — لن تُرفع مرة أخرى');
      }
      if (patient.reportDoc && patient.reportDoc.docId) {
        var repUrl = WD.docUrl(patient.reportDoc.docId);
        if (repUrl) reportUpload.setSaved({ name: patient.reportDoc.name, dataUrl: repUrl, docId: patient.reportDoc.docId }, 'محفوظ — يُستخدم تلقائياً');
      }
      initializingDocs = false;
    }

    function fillProfileForm() {
      refreshPatient();
      $('#profPName').val(patient.name || '');
      $('#profPPhone').val(patient.phone || '');
      $('#profPNationalId').val(patient.nationalId || '');
      $('#profPBlood').val(patient.bloodType || '');
      $('#profPGov').val(patient.gov || '');
      $('#profPAddress').val(patient.address || '');
      $('#profPHospital').val(patient.hospital || '');
      renderChronicCheckboxes($('#profChronicGrid'), 'prof', patient.chronic || []);
      $('#profChronicOther').val(patient.chronicOther || '').toggleClass('d-none', (patient.chronic || []).indexOf('other') === -1);
      renderNeedsCheckboxes($('#profNeedsGrid'), patient.needs || []);
    }

    $('#profChronicGrid').on('change', '.js-chronic-cb', function () {
      $('#profChronicOther').toggleClass('d-none', !$('#prof_ch_other').is(':checked'));
    });

    $('#profPNationalId').on('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 14);
    });

    $('#pProfileForm').on('submit', function (e) {
      e.preventDefault();
      $(this).addClass('was-validated');
      if (!this.checkValidity()) { wdToast('برجاء التحقق من البيانات المدخلة', 'error'); return; }
      WD.updatePatient(patient.id, function (p) {
        p.name = $.trim($('#profPName').val());
        p.nationalId = $.trim($('#profPNationalId').val());
        p.bloodType = $('#profPBlood').val();
        p.gov = $('#profPGov').val();
        p.address = $.trim($('#profPAddress').val());
        p.hospital = $.trim($('#profPHospital').val());
        p.chronic = getCheckedValues($('#profChronicGrid'));
        p.chronicOther = $.trim($('#profChronicOther').val());
        p.needs = getCheckedValues($('#profNeedsGrid'));
      });
      renderHeader();
      wdToast('تم حفظ بياناتك وحالتك الصحية بنجاح');
    });

    $('#pLogoutBtn').on('click', function () {
      WD.logoutPatient();
      location.reload();
    });

    // Hash deep-link support
    var hash = (location.hash || '').replace('#', '');
    var hashMap = { requests: '#btn-acc-orders', orders: '#btn-acc-orders', docs: '#btn-acc-docs', profile: '#btn-acc-profile' };
    if (hashMap[hash]) {
      bootstrap.Tab.getOrCreateInstance(document.querySelector(hashMap[hash])).show();
    }

    // Patient -> Bank 24h blind rating modal
    var pRatingModalEl = document.getElementById('patientRatingModal');
    var pRatingModal = pRatingModalEl ? new bootstrap.Modal(pRatingModalEl) : null;
    var activePCode = null;

    function setPStars(n) {
      $('#patientRatingScore').val(n);
      $('#patientStarPicker .wd-star-btn').each(function () {
        $(this).toggleClass('active', (+$(this).data('val')) <= n);
      });
    }

    $('#accBookingsList').on('click', '.js-p-open-rating', function () {
      activePCode = $(this).data('code');
      $('#patientRatingSub').text('الطلب ' + activePCode + ' · ' + ($(this).data('bank') || 'بنك الدم'));
      setPStars(5);
      $('#patientRatingComment').val('');
      if (pRatingModal) pRatingModal.show();
    });

    $('#patientStarPicker').on('click', '.wd-star-btn', function () {
      setPStars(+$(this).data('val'));
    });

    $('#patientRatingForm').on('submit', function (e) {
      e.preventDefault();
      if (!activePCode) return;
      var res = WD.submitRating(activePCode, 'patient', $('#patientRatingScore').val(), $('#patientRatingComment').val());
      if (res.error) { wdToast(res.error, 'error'); return; }
      wdToast('تم إرسال تقييمك السري — ستظهر التقييمات المتبادلة بعد 24 ساعة من إتمام الطلب');
      if (pRatingModal) pRatingModal.hide();
      renderOrders();
    });

    renderHeader();
    renderOrders();
    initDocs();
    fillProfileForm();

    window.addEventListener('storage', function (e) {
      if (e.key === WD.REQ_KEY || e.key === WD.BOOK_KEY || e.key === WD.NOTIF_KEY) {
        renderOrders();
      }
      if (e.key === WD.PATIENTS_KEY) {
        renderHeader();
      }
    });
  }

  /* ---------- Boot ---------- */
  if (patient) initMember();
  else initGuest();
});
