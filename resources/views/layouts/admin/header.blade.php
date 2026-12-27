@php
    $adminLogo = setting()->logo ? get_file(setting()->logo) : asset('Site/assets/img/logo.png');
    $adminFav = setting()->fav_icon ? get_file(setting()->fav_icon) : asset('Site/assets/img/favicon.png');
@endphp
<!-- Header -->
<div class="app-header header">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <a class="header-brand d-md-none" href="{{ route('admin.home') }}">
                <img src="{{ $adminLogo }}" class="header-brand-img mobile-icon" alt="{{ setting()->name }}">
                <img src="{{ $adminLogo }}" class="header-brand-img desktop-logo mobile-logo" alt="{{ setting()->name }}">
            </a>
            <a aria-label="Hide Sidebar" class="app-sidebar__toggle" data-toggle="sidebar" href="#">
                <svg xmlns="http://www.w3.org/2000/svg" height="24" viewBox="0 0 24 24" width="24">
                    <path d="M0 0h24v24H0V0z" fill="none" />
                    <path d="M21 11.01L3 11v2h18zM3 16h12v2H3zM21 6H3v2.01L21 8z" /></svg>
            </a><!-- sidebar-toggle-->

            <div class="d-flex align-items-center mr-auto header-right-icons header-search-icon" style="gap: 8px;">
                <a href="{{ route('home') }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-sm btn-primary-light d-none d-sm-inline-flex align-items-center"
                   style="border-radius: 10px; padding: 6px 14px; font-size: 12.5px; gap: 6px;"
                   title="معاينة الموقع العام">
                    <i class="fe fe-globe"></i>
                    <span>زيارة الموقع</span>
                </a>

                <div class="dropdown d-none d-lg-flex">
                    <a class="nav-link icon full-screen-link nav-link-bg" title="ملء الشاشة">
                        <svg xmlns="http://www.w3.org/2000/svg" height="24" viewBox="0 0 24 24" width="24" class="fullscreen-button">
                            <path d="M0 0h24v24H0V0z" fill="none" />
                            <circle cx="12" cy="12" opacity=".3" r="3" />
                            <path d="M7 12c0 2.76 2.24 5 5 5s5-2.24 5-5-2.24-5-5-5-5 2.24-5 5zm8 0c0 1.65-1.35 3-3 3s-3-1.35-3-3 1.35-3 3-3 3 1.35 3 3zM3 19c0 1.1.9 2 2 2h4v-2H5v-4H3v4zM3 5v4h2V5h4V3H5c-1.1 0-2 .9-2 2zm18 0c0-1.1-.9-2-2-2h-4v2h4v4h2V5zm-2 14h-4v2h4c1.1 0 2-.9 2-2v-4h-2v4z" /></svg>
                    </a>
                </div><!-- FULL-SCREEN -->

                <div class="dropdown profile-1">
                    <a href="#" data-toggle="dropdown" class="nav-link pl-2 pr-2 leading-none d-flex align-items-center">
                        <span>
                            <img src="{{ $adminFav }}" alt="profile-user" class="avatar ml-xl-3 profile-user brround cover-image" style="background-color: #fff;">
                        </span>
                        <div class="text-right d-none d-xl-block">
                            <h6 class="text-dark mb-0 fs-13 font-weight-bold">{{ admin()->user()?->name ?? 'المدير' }}</h6>
                            <small class="text-muted" style="font-size: 11px;">مدير المنظومة</small>
                        </div>
                    </a>
                    <div class="dropdown-menu dropdown-menu-left dropdown-menu-arrow">
                        <a class="dropdown-item" href="{{ route('admin_profile') }}">
                            <i class="dropdown-icon fe fe-user"></i> الملف الشخصي
                        </a>
                        <a class="dropdown-item" href="{{ route('settings.index') }}">
                            <i class="dropdown-icon fe fe-settings"></i> إعدادات المنظومة
                        </a>
                        <div class="dropdown-divider my-1"></div>
                        <a class="dropdown-item text-danger" href="{{ route('admin.logout') }}">
                            <i class="dropdown-icon fe fe-log-out"></i> تسجيل الخروج
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

