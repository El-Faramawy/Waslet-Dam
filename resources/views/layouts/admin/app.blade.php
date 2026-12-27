<!doctype html>
<html lang="ar" dir="rtl">

<head>

    @include('layouts.admin.css')

</head>

<body class="app sidebar-mini">


<!-- GLOBAL-LOADER -->
<div id="global-loader">
    <div class="gl-box">
        <div class="wd-ecg-wrap" aria-hidden="true">
            <div class="wd-drop-pulse">
                <svg viewBox="0 0 36 44" width="32" height="40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M18 2C18 2 4 17.6 4 28C4 35.732 10.268 42 18 42C25.732 42 32 35.732 32 28C32 17.6 18 2 18 2Z" fill="url(#wdDropGrad)"/>
                    <path d="M12.5 28.5C12.5 31.8 14.9 34.5 18 34.5" stroke="rgba(255,255,255,0.65)" stroke-width="2.4" stroke-linecap="round"/>
                    <defs>
                        <linearGradient id="wdDropGrad" x1="18" y1="2" x2="18" y2="42" gradientUnits="userSpaceOnUse">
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
        <p class="gl-text">جاري التحميل...</p>
        <p class="gl-sub">{{ setting()->name }} — يرجى الانتظار</p>
    </div>
</div>
<!-- /GLOBAL-LOADER -->


<!-- PAGE -->
<div class="page">
    <div class="page-main">

    @include('layouts.admin.sidebar')
    <!-- Header -->
    @include('layouts.admin.header')

    <!--Content-area open-->
        <div class="app-content">
            <div class="side-app">
                <!-- PAGE-HEADER -->
                @hasSection('hide_page_header')
                @else
                <div class="page-header">
                    <div>
                        <h1 class="page-title">@yield('page_title')</h1>
                        <ol class="breadcrumb">
                            @if(request()->routeIs('admin.home') || request()->routeIs('/') || trim($__env->yieldContent('page_title')) === 'لوحة التحكم' || trim($__env->yieldContent('page_title')) === 'الرئيسية')
                                <li class="breadcrumb-item active" aria-current="page"><i class="fe fe-home ml-1"></i>الرئيسية</li>
                            @else
                                <li class="breadcrumb-item"><a href="{{route('admin.home')}}"><i class="fe fe-home ml-1"></i>الرئيسية</a></li>
                                <li class="breadcrumb-item active" aria-current="page">@yield('page_title')</li>
                            @endif
                        </ol>
                    </div>
                </div>
                @endif
                <!-- PAGE-HEADER END -->
                @yield('content')

            </div><!-- End Page -->
        </div>
        <!-- CONTAINER END -->
    </div>

    <!-- FOOTER -->
@include('layouts.admin.footer')

<!-- FOOTER END -->
</div>
<!-- BACK-TO-TOP -->
<a href="#top" id="back-to-top"><i class="fa fa-angle-up"></i></a>

@include('layouts.admin.js')


</body>

</html>
