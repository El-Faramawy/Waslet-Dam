/* =========================================================
   وصلة دم | Lightweight shared toast & error helpers
   (Standalone — does NOT depend on legacy mock data.js)
   ========================================================= */
(function (window, $) {
  'use strict';

  window.wdToast = function (msg, type, actionUrl) {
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
    if (actionUrl) {
      $toast.css('cursor', 'pointer').attr('title', 'اضغط للفتح').on('click', function () {
        window.location.href = actionUrl;
      });
    }
    $wrap.append($toast);
    setTimeout(function () {
      $toast.fadeOut(300, function () { $toast.remove(); });
    }, actionUrl ? 6500 : 3800);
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

  // Web Audio API notification chimes (zero audio assets, auto-unlocks on first gesture)
  var audioCtx = null;
  var SOUND_KEY = 'wd_sound_enabled';

  function isSoundOn() {
    try { return localStorage.getItem(SOUND_KEY) !== '0'; } catch (e) { return true; }
  }

  function ensureAudioCtx() {
    var Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtx) {
      try { audioCtx = new Ctx(); } catch (e) { return null; }
    }
    if (audioCtx.state === 'suspended') {
      audioCtx.resume().catch(function () {});
    }
    return audioCtx;
  }

  $(document).one('click touchstart keydown', function () {
    ensureAudioCtx();
  });

  window.wdPlaySound = function (kind) {
    if (!isSoundOn()) return;
    var ctx = ensureAudioCtx();
    if (!ctx) return;
    var tones = kind === 'urgent'
      ? [880, 1175, 1568]
      : (kind === 'offer' ? [659, 988] : [784, 1046]);
    var now = ctx.currentTime;
    tones.forEach(function (freq, idx) {
      try {
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.type = kind === 'urgent' ? 'triangle' : 'sine';
        osc.frequency.setValueAtTime(freq, now + idx * 0.13);
        gain.gain.setValueAtTime(0.0001, now + idx * 0.13);
        gain.gain.exponentialRampToValueAtTime(0.18, now + idx * 0.13 + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.13 + 0.26);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now + idx * 0.13);
        osc.stop(now + idx * 0.13 + 0.28);
      } catch (e) {}
    });
  };

  function syncSoundButtons() {
    var on = isSoundOn();
    $('.js-toggle-sound').each(function () {
      $(this)
        .attr('title', on ? 'كتم صوت الإشعارات' : 'تفعيل صوت الإشعارات')
        .attr('aria-label', on ? 'كتم صوت الإشعارات' : 'تفعيل صوت الإشعارات')
        .find('i')
        .attr('class', on ? 'bi bi-volume-up-fill text-wd fs-5' : 'bi bi-volume-mute-fill text-muted fs-5');
    });
  }

  $(function () { syncSoundButtons(); });
  $(document).on('click', '.js-toggle-sound', function () {
    var next = !isSoundOn();
    try { localStorage.setItem(SOUND_KEY, next ? '1' : '0'); } catch (e) {}
    syncSoundButtons();
    if (next) {
      window.wdPlaySound('status');
      window.wdToast('تم تفعيل صوت التنبيهات والإشعارات', 'info');
    } else {
      window.wdToast('تم كتم صوت التنبيهات', 'info');
    }
  });

  // Guest order code persistence helpers (for non-logged-in users tracking orders across refreshes)
  window.wdSaveGuestCode = function (type, code) {
    if (!code) return;
    var key = type === 'booking' ? 'wd_guest_book_codes' : 'wd_guest_req_codes';
    try {
      var list = JSON.parse(localStorage.getItem(key) || '[]');
      if (!Array.isArray(list)) list = [];
      if (list.indexOf(code) === -1) {
        list.unshift(code);
        localStorage.setItem(key, JSON.stringify(list.slice(0, 20)));
      }
    } catch (e) {}
  };

  window.wdGetGuestCodes = function (type) {
    var key = type === 'booking' ? 'wd_guest_book_codes' : 'wd_guest_req_codes';
    try {
      var list = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(list) ? list : [];
    } catch (e) {
      return [];
    }
  };
})(window, jQuery);
