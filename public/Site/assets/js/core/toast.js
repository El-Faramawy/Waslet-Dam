/* =========================================================
   وصلة دم | Lightweight shared toast & error helpers
   (Standalone — does NOT depend on legacy mock data.js)
   ========================================================= */
(function (window, $) {
  'use strict';

  window.wdToast = function (msg, type) {
    type = type || 'success';
    var icons = {
      success: 'bi-check-circle-fill',
      error: 'bi-exclamation-octagon-fill',
      info: 'bi-info-circle-fill',
      warning: 'bi-exclamation-triangle-fill'
    };
    var $wrap = $('.wd-toast-wrap');
    if (!$wrap.length) {
      $wrap = $('<div class="wd-toast-wrap" role="status" aria-live="polite"></div>').appendTo('body');
    }
    var iconClass = icons[type] || icons.info;
    var $toast = $('<div class="wd-toast ' + type + '"><i class="bi ' + iconClass + '"></i><span></span></div>');
    $toast.find('span').text(String(msg || ''));
    $wrap.append($toast);
    setTimeout(function () {
      $toast.fadeOut(300, function () { $toast.remove(); });
    }, 3800);
  };

  window.wdFirstError = function (xhr, fallback) {
    var json = xhr && xhr.responseJSON ? xhr.responseJSON : null;
    if (json && json.errors) {
      if (Array.isArray(json.errors) && json.errors.length) {
        return String(json.errors[0]);
      }
      if (typeof json.errors === 'object') {
        var flat = Object.values(json.errors).reduce(function (acc, val) {
          return acc.concat(Array.isArray(val) ? val : [val]);
        }, []);
        if (flat.length && flat[0]) {
          return String(flat[0]);
        }
      }
    }
    if (json && json.message) {
      return String(json.message);
    }
    return fallback || 'حدث خطأ غير متوقع، يرجى المحاولة مرة أخرى.';
  };

  function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text).catch(function () {
        return fallbackCopy(text);
      });
    }
    return fallbackCopy(text);
  }

  function fallbackCopy(text) {
    return new Promise(function (resolve) {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(ta);
      resolve();
    });
  }

  function escPhone(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  window.wdPhoneHtml = function (phone, extraClass) {
    var raw = $.trim(String(phone == null ? '' : phone));
    if (!raw || raw === '-') {
      return '<span class="text-muted small">-</span>';
    }
    if (raw.indexOf('*') !== -1) {
      return '<span class="small text-muted font-monospace" dir="ltr">' + escPhone(raw) + '</span>';
    }
    var dial = raw.replace(/[^0-9+]/g, '');
    var cls = extraClass || 'wd-phone-sub';
    return '<span class="wd-phone-wrap">' +
      '<a href="tel:' + escPhone(dial) + '" class="' + cls + '">' +
      '<i class="bi bi-telephone-fill"></i><span class="font-monospace" dir="ltr">' + escPhone(raw) + '</span></a>' +
      '<button type="button" class="wd-copy-btn js-copy-phone no-print" data-copy="' + escPhone(raw) + '" title="نسخ الرقم" aria-label="نسخ الرقم">' +
      '<i class="bi bi-copy"></i></button>' +
      '</span>';
  };

  $(document).on('click', '.js-copy-phone', function (event) {
    event.preventDefault();
    event.stopPropagation();
    var $btn = $(this);
    var val = String($btn.attr('data-copy') || '').trim();
    if (!val) return;
    copyText(val).then(function () {
      $btn.addClass('copied').html('<i class="bi bi-check2"></i>');
      window.wdToast('تم نسخ الرقم: ' + val, 'success');
      setTimeout(function () {
        $btn.removeClass('copied').html('<i class="bi bi-copy"></i>');
      }, 1600);
    });
  });

  // Guarantee active highlight sync on all Bootstrap pill kind-bars
  $(document).on('click shown.bs.tab', '.wd-kind-pills [data-bs-toggle="pill"]', function () {
    var $btn = $(this);
    var $group = $btn.closest('.wd-kind-pills');
    $group.find('[data-bs-toggle="pill"]').removeClass('active').attr('aria-selected', 'false');
    $btn.addClass('active').attr('aria-selected', 'true');
  });
})(window, jQuery);
