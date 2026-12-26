<!--APP-SIDEBAR-->
<div class="app-sidebar__overlay" data-toggle="sidebar"></div>
<aside class="app-sidebar">
    <div class="side-header">
        <a class="header-brand1" href="{{ route('admin.home') }}">
            <img src="{{ get_file(setting()->logo) }}" class="header-brand-img desktop-logo" alt="logo">
            <img src="{{ get_file(setting()->logo) }}" class="header-brand-img toggle-logo" alt="logo">
            <img src="{{ get_file(setting()->logo) }}" class="header-brand-img light-logo" alt="logo">
            <img src="{{ get_file(setting()->logo) }}" class="header-brand-img light-logo1" alt="logo">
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
                <i class="fe fe-map-pin side-category-icon"></i>
                <span class="side-category-text">البيانات الأساسية</span>
            </div>
        </li>

        <x-sidebar-link href="{{ route('cities.index') }}">
            <i class="fe fe-map-pin side-menu__icon"></i>
            <span class="side-menu__label">المحافظات</span>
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
