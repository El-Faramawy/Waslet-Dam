<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', (setting()->name ?: 'وصلة دم'))</title>
    <meta name="description" content="@yield('meta_description', 'وصلة دم - منصة تربط المرضى ببنوك الدم والمستشفيات لمعرفة توفر فصائل الدم والمشتقات الدموية والحجز الفوري.')">
    <meta name="theme-color" content="#C62828">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('Site/assets/img/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('Site/assets/img/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('Site/assets/css/style.css') }}?v={{ filemtime(public_path('Site/assets/css/style.css')) }}">
    @stack('styles')
</head>
<body @yield('body_attrs')>
    @yield('content')

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('Site/assets/js/core/toast.js') }}?v={{ filemtime(public_path('Site/assets/js/core/toast.js')) }}"></script>
    <script src="{{ asset('Site/assets/js/core/animations.js') }}?v={{ filemtime(public_path('Site/assets/js/core/animations.js')) }}"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });
    </script>
    @include('Site.parts.live-poller-js')
    @stack('scripts')
</body>
</html>
