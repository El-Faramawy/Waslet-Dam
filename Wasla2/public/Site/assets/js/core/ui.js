/* =========================================================
   وصلة دم | Shared UI helpers (needs jQuery + data.js)
   - Image upload boxes (with "saved in your account" support)
   - Patient navbar button (login / my account + offers badge)
   - Product pickers
   ========================================================= */
(function (window, $) {
  'use strict';

  var WDUI = {};

  /* ---------- Image compression ---------- */
  WDUI.readImage = function (file, cb) {
    if (!file) return;
    if (file.type.indexOf('image/') !== 0) { wdToast('برجاء اختيار ملف صورة صالح (JPG أو PNG)', 'error'); return; }
    if (file.size > 5 * 1024 * 1024) { wdToast('حجم الصورة يجب ألا يتجاوز 5 ميجابايت', 'error'); return; }
    var reader = new FileReader();
    reader.onload = function (ev) {
      var rawUrl = ev.target.result;
      var img = new Image();
      img.onload = function () {
        var out = rawUrl;
        try {
          var maxW = 900, scale = Math.min(1, maxW / (img.width || maxW));
          var canvas = document.createElement('canvas');
          canvas.width = Math.round(img.width * scale);
          canvas.height = Math.round(img.height * scale);
          canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
          out = canvas.toDataURL('image/jpeg', 0.72);
        } catch (err) { out = rawUrl; }
        cb({ name: file.name, dataUrl: out });
      };
      img.onerror = function () { cb({ name: file.name, dataUrl: rawUrl }); };
      img.src = rawUrl;
    };
    reader.readAsDataURL(file);
  };

  /**
   * Bind a `.wd-upload-box` (see booking.html markup).
   * opts: { box, input, err, onChange(doc|null) }
   * API:  get(), setSaved(doc, label), clear()
   *   doc = { name, dataUrl, docId?, saved? }
   */
  WDUI.bindUpload = function (opts) {
    var $box = $(opts.box), $input = $(opts.input), $err = $(opts.err);
    var current = null;

    function show(doc, savedLabel) {
      current = doc;
      $box.addClass('has-file').removeClass('is-invalid');
      $err.addClass('d-none');
      $box.find('.wd-upload-placeholder').addClass('d-none');
      var $prev = $box.find('.wd-upload-preview').removeClass('d-none');
      $prev.find('img').attr('src', doc.dataUrl);
      $prev.find('.name').text(doc.name || '');
      $prev.find('.wd-saved-badge').remove();
      if (savedLabel) {
        $prev.prepend('<span class="wd-saved-badge"><i class="bi bi-cloud-check-fill"></i> ' + WD.esc(savedLabel) + '</span>');
      }
      if (opts.onChange) opts.onChange(current);
    }

    function clear() {
      current = null;
      $input.val('');
      $box.removeClass('has-file');
      $box.find('.wd-upload-placeholder').removeClass('d-none');
      $box.find('.wd-upload-preview').addClass('d-none').find('img').attr('src', '');
      $box.find('.wd-saved-badge').remove();
      if (opts.onChange) opts.onChange(null);
    }

    $box.on('click', function (e) {
      if ($(e.target).closest('.js-remove-file, .js-change-file').length) return;
      if ($box.hasClass('has-file')) return;
      $input[0].click();
    });
    $box.on('click', '.js-change-file', function (e) { e.stopPropagation(); $input[0].click(); });
    $box.on('click', '.js-remove-file', function (e) { e.stopPropagation(); clear(); });

    $input.on('change', function () {
      var file = this.files && this.files[0];
      if (!file) return;
      WDUI.readImage(file, function (doc) {
        // Same image as one already stored? reuse it (no duplicate upload)
        var reused = WD.docExists(doc.dataUrl);
        show(doc, reused ? 'صورة محفوظة مسبقاً — لن يتم رفعها مرة أخرى' : '');
      });
    });

    return {
      get: function () { return current; },
      setSaved: function (doc, label) { show($.extend({ saved: true }, doc), label || 'محفوظة في حسابك'); },
      clear: clear
    };
  };

  /** Persist an upload state object (from bindUpload().get()) → { name, docId } */
  WDUI.storeDoc = function (doc) {
    if (!doc) return { name: '', docId: null };
    var id = doc.docId || WD.saveDoc(doc.dataUrl, doc.name);
    if (!id) wdToast('تعذر حفظ صورة المستند (مساحة التخزين ممتلئة)', 'error');
    return { name: doc.name, docId: id };
  };

  /* ---------- Products ---------- */
  WDUI.productOptions = function (selected, isDisabled) {
    return WD.PRODUCTS.map(function (p) {
      var dis = isDisabled ? isDisabled(p.id) : false;
      return '<option value="' + p.id + '"' + (p.id === selected ? ' selected' : '') + (dis && p.id !== selected ? ' disabled' : '') + '>' + WD.esc(p.label) + '</option>';
    }).join('');
  };

  /** Radio-card grid. countFn(kindId) → number shown under the label (optional). */
  WDUI.productGrid = function (name, selected, countFn) {
    return WD.PRODUCTS.map(function (p, i) {
      var id = name + '_' + p.id;
      var c = countFn ? countFn(p.id) : null;
      return '<div>' +
        '<input type="radio" class="btn-check" name="' + name + '" id="' + id + '" value="' + p.id + '"' + (p.id === selected ? ' checked' : '') + '>' +
        '<label class="wd-product-btn" for="' + id + '">' +
          '<i class="bi ' + p.icon + '"></i>' +
          '<span class="pl">' + WD.esc(p.label) + '</span>' +
          '<span class="pe">' + WD.esc(p.en) + '</span>' +
          (c !== null ? '<span class="pc ' + (c ? '' : 'zero') + '">' + (c ? c + ' ' + p.unit + ' متاح' : 'غير متوفر') + '</span>' : '') +
        '</label></div>';
    }).join('');
  };

  /* ---------- Patient navbar button + live offer notifications ---------- */
  function myReqNotifs() {
    var ids = WD.getMyRequests().map(function (r) { return 'req:' + r.id; });
    return ids.reduce(function (all, to) { return all.concat(WD.getNotifs(to)); }, []);
  }

  WDUI.refreshPatientNav = function () {
    var p = WD.currentPatient();
    var openWithOffers = WD.getMyRequests().filter(function (r) { return r.status === 'open' && WD.pendingOffersCount(r) > 0; });
    var badge = openWithOffers.reduce(function (s, r) { return s + WD.pendingOffersCount(r); }, 0);

    $('.js-patient-nav').each(function () {
      var $a = $(this);
      var compact = $a.hasClass('wd-icon-btn');
      var label = p ? 'حسابي' : 'دخول المرضى';
      $a.attr('href', 'account.html').attr('title', p ? 'حسابي — ' + p.name : 'دخول / تسجيل حساب مريض');
      $a.html(
        '<i class="bi ' + (p ? 'bi-person-check-fill' : 'bi-person-circle') + '"></i>' +
        (compact ? '' : ' <span>' + label + '</span>') +
        (badge ? '<span class="wd-nav-badge">' + badge + '</span>' : '')
      );
    });
  };

  var seen = {};
  function snapshotSeen() { myReqNotifs().forEach(function (n) { seen[n.id] = true; }); }

  window.addEventListener('storage', function (e) {
    if (e.key !== WD.NOTIF_KEY && e.key !== WD.REQ_KEY && e.key !== WD.PATIENT_SESSION_KEY) return;
    if (e.key === WD.NOTIF_KEY && !window.WD_SKIP_NAV_NOTIF) {
      myReqNotifs().forEach(function (n) {
        if (!seen[n.id] && !n.read) wdToast(n.msg || n.title, 'info');
      });
    }
    snapshotSeen();
    WDUI.refreshPatientNav();
  });

  $(function () {
    snapshotSeen();
    WDUI.refreshPatientNav();
  });

  WDUI.starsHtml = function (score) {
    score = Math.max(0, Math.min(5, Math.round(score || 0)));
    var out = '<span class="wd-stars-ro" aria-label="' + score + ' من 5">';
    for (var i = 1; i <= 5; i++) {
      out += '<i class="bi ' + (i <= score ? 'bi-star-fill' : 'bi-star') + '"></i>';
    }
    return out + '</span>';
  };

  window.WDUI = WDUI;
})(window, jQuery);

