/* =========================================================
   وصلة دم | Blood Bank Login Page Controller
   ========================================================= */
$(function () {
  'use strict';

  var dashUrl = (window.__WD_CONFIG__ && window.__WD_CONFIG__.routes && window.__WD_CONFIG__.routes.bankDashboard) || 'dashboard.html';
  if (WD.currentBank()) { location.href = dashUrl; return; }

  WD.getBanks().slice(0, 4).forEach(function (b) {
    $('#demoAccounts').append(
      '<div class="col-sm-6"><div class="wd-demo-acc" data-user="' + WD.esc(b.email) + '">' +
      '<div class="d-flex justify-content-between align-items-center"><b class="ltr text-wd">' + WD.esc(b.username) + '</b><small class="text-muted ltr">' + WD.esc(b.email) + '</small></div>' +
      '<div class="text-muted text-truncate mt-1">' + WD.esc(b.name) + '</div></div></div>'
    );
  });

  $('#demoAccounts').on('click', '.wd-demo-acc', function () {
    $('#username').val($(this).data('user'));
    $('#password').val('123456');
    $('#loginError').addClass('d-none');
  });

  $('#togglePass').on('click', function () {
    var $p = $('#password'), show = $p.attr('type') === 'password';
    $p.attr('type', show ? 'text' : 'password');
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
  });

  $('#loginForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#loginBtn');
    if (!this.checkValidity()) { $(this).addClass('was-validated'); return; }
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm ms-2"></span> جارٍ التحقق...');

    setTimeout(function () {
      WDService.bank.login($('#username').val(), $('#password').val()).then(function (res) {
        if (res && !res.error) { location.href = dashUrl; return; }
        $('#loginError').removeClass('d-none');
        $btn.prop('disabled', false).html('<i class="bi bi-box-arrow-in-left ms-1"></i> تسجيل الدخول');
      });
    }, 350);
  });
});
