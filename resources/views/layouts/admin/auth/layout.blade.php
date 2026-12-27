<!doctype html>
<html lang="ar" dir="rtl">

<head>

    <!-- META DATA -->
    <meta charset="UTF-8">
    <meta name='viewport' content='width=device-width, initial-scale=1.0, user-scalable=0'>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="{{ setting()->name }} — لوحة تحكم إدارة منصة بنوك الدم">
    <meta name="author" content="{{ setting()->name }}">
    <meta name="keywords" content="{{ setting()->name }}, وصلة دم, بنك دم, تبرع بالدم, لوحة التحكم">

    <!-- FAVICON -->
    <link rel="shortcut icon" type="image/x-icon" href="{{ setting()->fav_icon ? get_file(setting()->fav_icon) : asset('Site/assets/img/favicon.png') }}" />

    <!-- TITLE -->
    <title>{{ setting()->name }} — تسجيل الدخول</title>

    <!-- BOOTSTRAP CSS -->
    <link href="{{url('Admin')}}/assets/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet" />

    <!-- STYLE CSS -->
    <link href="{{url('Admin')}}/assets/css-rtl/style.css" rel="stylesheet"/>
    <link href="{{url('Admin')}}/assets/css-rtl/skin-modes.css" rel="stylesheet"/>
    <link href="{{url('Admin')}}/assets/css-rtl/dark-style.css" rel="stylesheet"/>

    <!-- CUSTOM SCROLL BAR CSS-->
    <link href="{{url('Admin')}}/assets/plugins/scroll-bar/jquery.mCustomScrollbar.css" rel="stylesheet"/>

    <!-- FONT-ICONS CSS -->
    <link href="{{url('Admin')}}/assets/css/icons.css" rel="stylesheet"/>

    <!-- INTERNAL SINGLE-PAGE CSS -->
    <link href="{{url('Admin')}}/assets/plugins/single-page/css/main.css" rel="stylesheet" type="text/css">

    <!-- COLOR SKIN CSS -->
    <link id="theme" rel="stylesheet" type="text/css" media="all" href="{{url('Admin')}}/assets/colors/color1.css" />

    <link rel="stylesheet" type="text/css" href="{{url('Admin')}}/assets/plugins/toastify/toastify.min.css">

    <!-- GOOGLE FONTS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body, input, button, select, textarea, h1, h2, h3, h4, h5, h6, p, a, label {
            font-family: 'Cairo', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        }

        .fa {
            font-family: FontAwesome !important;
        }

        /* Global ECG Heartbeat Loader */
        #global-loader {
            display: none;
            position: fixed;
            z-index: 50000 !important;
            inset: 0;
            background: rgba(15, 23, 42, 0.72) !important;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        #global-loader.active {
            display: flex !important;
        }
        .gl-box {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 22px;
            padding: 32px 44px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(198, 40, 40, 0.22);
            animation: gl-pop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
        @keyframes gl-pop {
            from { transform: scale(0.86); opacity: 0; }
            to   { transform: scale(1);    opacity: 1; }
        }
        .wd-ecg-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }
        .wd-drop-pulse {
            animation: wd-heartbeat 1.3s ease-in-out infinite;
            filter: drop-shadow(0 6px 14px rgba(198, 40, 40, 0.38));
        }
        @keyframes wd-heartbeat {
            0%, 100% { transform: scale(1); }
            14% { transform: scale(1.16); }
            28% { transform: scale(0.98); }
            42% { transform: scale(1.12); }
            70% { transform: scale(1); }
        }
        .wd-ecg-svg {
            display: block;
            overflow: visible;
        }
        .wd-ecg-track {
            stroke: #FEE2E2;
            stroke-width: 2.5;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .wd-ecg-line {
            stroke: #C62828;
            stroke-width: 3;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-dasharray: 280;
            stroke-dashoffset: 280;
            animation: wd-ecg-draw 1.45s cubic-bezier(0.4, 0, 0.2, 1) infinite;
            filter: drop-shadow(0 0 6px rgba(198, 40, 40, 0.45));
        }
        @keyframes wd-ecg-draw {
            0%   { stroke-dashoffset: 280; opacity: 0.35; }
            45%  { stroke-dashoffset: 0;   opacity: 1; }
            85%  { stroke-dashoffset: -280; opacity: 0.9; }
            100% { stroke-dashoffset: -280; opacity: 0.2; }
        }
        .gl-dots { display: flex; gap: 6px; align-items: center; }
        .gl-dot { width: 8px; height: 8px; border-radius: 50%; animation: gl-bounce 1.2s ease-in-out infinite; }
        .gl-dot:nth-child(1) { animation-delay: 0s;   background: #C62828; }
        .gl-dot:nth-child(2) { animation-delay: 0.2s; background: #EF4444; }
        .gl-dot:nth-child(3) { animation-delay: 0.4s; background: #1E293B; }
        @keyframes gl-bounce {
            0%, 80%, 100% { transform: scale(0.7); opacity: 0.45; }
            40%           { transform: scale(1.15); opacity: 1; }
        }
        .gl-text { font-family: 'Cairo', sans-serif !important; font-size: 15px; font-weight: 800; color: #0F172A; margin: 0; }
        .gl-sub  { font-family: 'Cairo', sans-serif !important; font-size: 12px; font-weight: 600; color: #64748B; margin: 0; }
        #global-loader .loader-img { display: none !important; }
    </style>
    @stack('css')
</head>

<body class="app sidebar-mini">

<!-- BACKGROUND-IMAGE -->
<div class="login-img">

    <!-- GLOBAL LOADER -->
    <div id="global-loader">
        <div class="gl-box">
            <div class="wd-ecg-wrap" aria-hidden="true">
                <div class="wd-drop-pulse">
                    <svg viewBox="0 0 36 44" width="32" height="40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M18 2C18 2 4 17.6 4 28C4 35.732 10.268 42 18 42C25.732 42 32 35.732 32 28C32 17.6 18 2 18 2Z" fill="url(#wdAuthDrop)"/>
                        <path d="M12.5 28.5C12.5 31.8 14.9 34.5 18 34.5" stroke="rgba(255,255,255,0.65)" stroke-width="2.4" stroke-linecap="round"/>
                        <defs>
                            <linearGradient id="wdAuthDrop" x1="18" y1="2" x2="18" y2="42" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#EF4444"/>
                                <stop offset="1" stop-color="#B91C1C"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <svg class="wd-ecg-svg" viewBox="0 0 180 56" width="180" height="56" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <polyline class="wd-ecg-track" points="0,30 34,30 46,30 56,14 66,46 78,8 90,42 100,24 110,30 144,30 180,30"/>
                    <polyline class="wd-ecg-line" points="0,30 34,30 46,30 56,14 66,46 78,8 90,42 100,24 110,30 144,30 180,30"/>
                </svg>
            </div>
            <div class="gl-dots">
                <div class="gl-dot"></div>
                <div class="gl-dot"></div>
                <div class="gl-dot"></div>
            </div>
            <p class="gl-text">جاري تسجيل الدخول...</p>
            <p class="gl-sub">{{ setting()->name }} — يرجى الانتظار</p>
        </div>
    </div>
    <!-- End GLOBAL LOADER -->

    <!-- PAGE -->
    <div class="page">
        <div class="">
            @yield('content')
        </div>
    </div>
    <!-- END PAGE -->
</div>
<!-- BACKGROUND-IMAGE CLOSED -->

<!-- JQUERY JS -->
<script src="{{url('Admin')}}/assets/js/jquery-3.4.1.min.js"></script>

<!-- BOOTSTRAP JS -->
<script src="{{url('Admin')}}/assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="{{url('Admin')}}/assets/plugins/bootstrap/js/popper.min.js"></script>

<!-- SPARKLINE JS-->
<script src="{{url('Admin')}}/assets/js/jquery.sparkline.min.js"></script>

<!-- CHART-CIRCLE JS-->
<script src="{{url('Admin')}}/assets/js/circle-progress.min.js"></script>

<!-- RATING STARJS -->
<script src="{{url('Admin')}}/assets/plugins/rating/jquery.rating-stars.js"></script>

<!-- EVA-ICONS JS -->
<script src="{{url('Admin')}}/assets/iconfonts/eva.min.js"></script>

<!-- CUSTOM SCROLLBAR JS-->
<script src="{{url('Admin')}}/assets/plugins/scroll-bar/jquery.mCustomScrollbar.concat.min.js"></script>

<!-- CUSTOM JS -->
<script src="{{url('Admin')}}/assets/js/custom.js"></script>

<script type="text/javascript" src="{{url('Admin')}}/assets/plugins/toastify/toastify.js"></script>

@include('layouts.admin.inc.toaster')

@include('layouts.admin.inc.my-form')

@stack('js')

</body>

</html>
