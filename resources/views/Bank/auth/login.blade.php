<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>دخول بنوك الدم | {{ setting()->name ?: 'وصلة دم' }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('Site/assets/img/favicon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('Site/assets/css/style.css') }}">
</head>
<body>
    <main class="wd-auth">
        <div class="container-fluid">
            <div class="row min-vh-100">
                <aside class="col-lg-5 wd-auth-side d-none d-lg-flex">
                    <div class="position-relative" style="z-index:2">
                        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-3 text-white text-decoration-none mb-4">
                            <img src="{{ asset('Site/assets/img/logo.png') }}" alt="وصلة دم" class="wd-auth-logo-lg">
                            <span><span class="d-block fs-2 fw-900">وصلة دم</span><small class="opacity-75">بوابة بنوك الدم والمستشفيات</small></span>
                        </a>
                        <h1 class="fw-800 mb-3" style="line-height:1.5">رصيدك المحدّث..<br>يعني حياة تُنقذ في الوقت المناسب</h1>
                        <p class="opacity-75 mb-4">لوحة تحكم متكاملة لإدارة أرصدة المشتقات الدموية، استقبال طلبات المرضى، ومتابعة الإحصائيات والتقارير المالية.</p>
                    </div>
                </aside>

                <section class="col-lg-7 d-flex align-items-center justify-content-center py-5 px-3">
                    <div class="wd-auth-form">
                        <a href="{{ route('home') }}" class="small text-muted text-decoration-none d-inline-block mb-3">
                            <i class="bi bi-arrow-right ms-1"></i> العودة لبوابة المرضى
                        </a>
                        <h2 class="fw-800 mb-1">دخول بنوك الدم</h2>
                        <p class="text-muted mb-4">سجّل الدخول بكود البنك أو البريد الإلكتروني.</p>

                        <div class="alert alert-danger d-none py-2" id="loginError"></div>

                        <form id="bankLoginForm">
                            <div class="mb-3">
                                <label class="form-label">كود البنك أو البريد الإلكتروني</label>
                                <input type="text" class="form-control" name="identifier" required placeholder="kasr أو kasr@wasletdam.eg" dir="ltr" style="text-align:right">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">كلمة المرور</label>
                                <input type="password" class="form-control" name="password" required placeholder="••••••">
                            </div>
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" checked>
                                <label class="form-check-label small" for="remember">تذكرني</label>
                            </div>
                            <button type="submit" class="btn btn-wd w-100 py-3" id="loginBtn">
                                <i class="bi bi-box-arrow-in-left ms-1"></i> تسجيل الدخول
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'), 'Accept': 'application/json' } });
        $('#bankLoginForm').on('submit', function (event) {
            event.preventDefault();
            const $btn = $('#loginBtn').prop('disabled', true);
            $.post({{ Js::from(route('bank.login.submit')) }}, $(this).serialize())
                .done(function (res) { window.location.href = res.data.redirect; })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON?.message || 'بيانات الدخول غير صحيحة.';
                    $('#loginError').text(msg).removeClass('d-none');
                })
                .always(function () { $btn.prop('disabled', false); });
        });
    </script>
</body>
</html>
