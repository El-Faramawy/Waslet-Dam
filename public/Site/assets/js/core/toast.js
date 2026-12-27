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
})(window, jQuery);
