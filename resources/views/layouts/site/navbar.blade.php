<nav class="navbar navbar-expand-lg wd-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
            <img src="{{ asset('Site/assets/img/logo.png') }}" class="wd-logo" alt="شعار وصلة دم">
            <span class="d-flex flex-column lh-sm">
                <span class="wd-brand-ar">{{ setting()->name ?: 'وصلة دم' }}</span>
                <small class="wd-brand-en">WASLET DAM</small>
            </span>
        </a>

        <div class="d-flex align-items-center gap-2 order-lg-last">
            @php
                $navPatient = patient()->user();
            @endphp
            <a href="{{ route('site.account') }}" class="btn btn-wd-light d-none d-sm-inline-flex align-items-center gap-2">
                <i class="bi {{ $navPatient ? 'bi-person-check-fill text-success' : 'bi-person-circle' }}"></i>
                <span>{{ $navPatient ? Str::words($navPatient->name, 2, '') : 'حسابي' }}</span>
            </a>
            <a href="{{ route('site.account') }}" class="btn btn-wd-light wd-icon-btn d-sm-none" aria-label="حسابي">
                <i class="bi {{ $navPatient ? 'bi-person-check-fill text-success' : 'bi-person-circle' }}"></i>
            </a>
            <a href="{{ url('bank/login') }}" class="btn btn-wd-outline d-none d-sm-inline-flex align-items-center gap-2">
                <i class="bi bi-hospital"></i> دخول بنوك الدم
            </a>
            <a href="{{ url('bank/login') }}" class="btn btn-wd-outline wd-icon-btn d-sm-none" title="دخول بنوك الدم" aria-label="دخول بنوك الدم">
                <i class="bi bi-hospital"></i>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="القائمة">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto gap-lg-1 mt-3 mt-lg-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">الرئيسية</a>
                </li>
                @if(request()->routeIs('home'))
                    <li class="nav-item"><a class="nav-link" href="#results">نتائج البحث</a></li>
                @endif
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('request*') ? 'active' : '' }}" href="{{ url('request') }}">طلب عاجل للبنوك</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-inline-flex align-items-center gap-1 {{ request()->routeIs('site.my-orders') ? 'active' : '' }}" href="{{ route('site.my-orders') }}">
                        طلباتي
                        <span id="navMyOrdersBadge" class="badge bg-danger rounded-pill d-none">0</span>
                    </a>
                </li>
                @if(request()->routeIs('home'))
                    <li class="nav-item"><a class="nav-link" href="#how">كيف تعمل المنصة</a></li>
                @endif
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('site.contact') ? 'active' : '' }}" href="{{ route('site.contact') }}">تواصل معنا</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
