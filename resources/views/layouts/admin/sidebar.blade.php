@php
    $sidebarLogo = setting()->logo ? get_file(setting()->logo) : asset('Site/assets/img/logo.png');
@endphp
<!--APP-SIDEBAR-->
<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar">
    <div class="side-header">
        <a class="header-brand1" href="{{ route('admin.home') }}">
            <img src="{{ $sidebarLogo }}" class="header-brand-img desktop-logo" alt="{{ setting()->name }}">
            <img src="{{ $sidebarLogo }}" class="header-brand-img toggle-logo" alt="{{ setting()->name }}">
            <img src="{{ $sidebarLogo }}" class="header-brand-img light-logo" alt="{{ setting()->name }}">
            <img src="{{ $sidebarLogo }}" class="header-brand-img light-logo1" alt="{{ setting()->name }}">
        </a>
    </div>
    <ul class="side-menu">
        <li class="side-item side-item-category">
            <div class="side-category-badge">
                <i class="fe fe-activity side-category-icon"></i>
                <span class="side-category-text">لوحة التحكم</span>
            </div>
        </li>

        <x-sidebar-link href="{{ route('admin.home') }}">
            <i class="fe fe-home side-menu__icon"></i>
            <span class="side-menu__label">الرئيسية</span>
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('admins.index') }}">
            <i class="fe fe-users side-menu__icon"></i>
            <span class="side-menu__label">المشرفين</span>
        </x-sidebar-link>

        <li class="side-item side-item-category">
            <div class="side-category-badge">
                <i class="fe fe-database side-category-icon"></i>
                <span class="side-category-text">المنظومة الطبية</span>
            </div>
        </li>

        <x-sidebar-link href="{{ route('blood-banks.index') }}">
            <i class="fe fe-activity side-menu__icon"></i>
            <span class="side-menu__label">بنوك الدم</span>
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('blood-products.index') }}">
            <i class="fe fe-layers side-menu__icon"></i>
            <span class="side-menu__label">المشتقات الدموية</span>
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('chronic-conditions.index') }}">
            <i class="fe fe-heart side-menu__icon"></i>
            <span class="side-menu__label">الأمراض المزمنة</span>
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('cities.index') }}">
            <i class="fe fe-map-pin side-menu__icon"></i>
            <span class="side-menu__label">المحافظات</span>
        </x-sidebar-link>

        <li class="side-item side-item-category">
            <div class="side-category-badge">
                <i class="fe fe-eye side-category-icon"></i>
                <span class="side-category-text">المتابعة والتواصل</span>
            </div>
        </li>

        <x-sidebar-link href="{{ route('bookings.index') }}">
            <i class="fe fe-calendar side-menu__icon"></i>
            <span class="side-menu__label">مراقبة الحجوزات</span>
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('booking-ratings.index') }}">
            <i class="fe fe-star side-menu__icon"></i>
            <span class="side-menu__label">مراقبة التقييمات</span>
        </x-sidebar-link>

        <x-sidebar-link href="{{ route('contact-messages.index') }}">
            <i class="fe fe-mail side-menu__icon"></i>
            <span class="side-menu__label">رسائل التواصل</span>
            @if(($unreadMessagesCount ?? 0) > 0)
                <span class="badge badge-danger rounded-pill mr-auto px-2 py-1" style="font-size: 11px;">{{ $unreadMessagesCount }}</span>
            @endif
        </x-sidebar-link>

        <li class="side-item side-item-category">
            <div class="side-category-badge">
                <i class="fe fe-settings side-category-icon"></i>
                <span class="side-category-text">الإعدادات العامة</span>
            </div>
        </li>

        <x-sidebar-link href="{{ route('settings.index') }}">
            <i class="fe fe-settings side-menu__icon"></i>
            <span class="side-menu__label">إعدادات المنظومة</span>
        </x-sidebar-link>
    </ul>
</aside>
<!--/APP-SIDEBAR-->
