<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'لوحة بنك الدم') | {{ setting()->name ?: 'وصلة دم' }}</title>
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
    <link rel="stylesheet" href="{{ asset('Site/assets/css/bank-dashboard.css') }}?v={{ filemtime(public_path('Site/assets/css/bank-dashboard.css')) }}">
    @stack('styles')
</head>
<body>
    <div class="wd-dash-shell">
        <aside class="offcanvas-lg offcanvas-start wd-sidebar" tabindex="-1" id="dashSidebar" aria-label="القائمة الجانبية">
            <div class="wd-sidebar-head">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <a href="{{ route('bank.dashboard') }}" class="d-flex align-items-center gap-2 min-w-0 flex-grow-1 text-white text-decoration-none" title="الرئيسية والإحصائيات">
                        <img src="{{ asset('Site/assets/img/logo.png') }}" alt="وصلة دم" class="wd-sidebar-logo">
                        <div class="min-w-0 flex-grow-1">
                            <small class="opacity-75 d-block lh-sm mb-1">لوحة تحكم بنك الدم</small>
                            <h5 class="fw-800 m-0 wd-sidebar-title">{{ $shellBank?->name ?: 'بنك الدم' }}</h5>
                        </div>
                    </a>
                    <button type="button" class="btn-close btn-close-white m-0 flex-shrink-0 d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#dashSidebar" aria-label="إغلاق"></button>
                </div>
            </div>

            <div class="offcanvas-body p-3 d-flex flex-column">
                <nav class="wd-sidebar-nav" aria-label="القائمة الرئيسية">
                    <div class="wd-sidebar-label">المتابعة والعمليات</div>
                    <x-bank.sidebar-link route="bank.dashboard" icon="bi-speedometer2" label="الرئيسية والإحصائيات" />
                    <x-bank.sidebar-link route="bank.inventory" icon="bi-box-seam-fill" label="إدارة الرصيد" />
                    <x-bank.sidebar-link route="bank.requests" icon="bi-broadcast" label="الطلبات الجديدة" :badge="$bankIncomingCount" badge-id="sideRequestsBadge" badge-class="bg-danger" />
                    <x-bank.sidebar-link route="bank.bookings" icon="bi-calendar2-week-fill" label="الحجوزات والطلبات الحالية" :badge="$bankPendingCount" badge-id="sideBookingsBadge" badge-class="bg-danger" />

                    <div class="wd-sidebar-label mt-3">السجلات والتسعير</div>
                    <x-bank.sidebar-link route="bank.patients" icon="bi-people-fill" label="العملاء المسجلون" />
                    <x-bank.sidebar-link route="bank.reports" icon="bi-file-earmark-bar-graph-fill" label="التقارير المفصلة" />
                    <x-bank.sidebar-link route="bank.pricing" icon="bi-tags-fill" label="الأسعار وشروط المتبرعين" />

                    <div class="wd-sidebar-label mt-3">الدعم والمساعدة</div>
                    <x-bank.sidebar-link route="bank.notifications" icon="bi-bell-fill" label="الإشعارات" :badge="$bankUnreadCount" badge-id="sideNotifBadge" badge-class="bg-danger" data-badge-class="js-unread-badge" />
                    <x-bank.sidebar-link route="bank.contact" icon="bi-headset" label="تواصل معنا والدعم" />
                </nav>

                <div class="wd-side-logout-wrap">
                    <form method="POST" action="{{ route('bank.logout') }}">
                        @csrf
                        <button type="submit" class="wd-side-link wd-side-logout">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>تسجيل الخروج</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="wd-dash-main">
            <header class="wd-dash-topbar no-print">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <button class="btn btn-light border wd-icon-btn wd-menu-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dashSidebar" aria-controls="dashSidebar" aria-label="القائمة">
                            <i class="bi bi-list fs-4"></i>
                            <span id="mobileMenuBadge" class="wd-nav-badge {{ ($bankIncomingCount + $bankPendingCount) <= 0 ? 'd-none' : '' }}">{{ $bankIncomingCount + $bankPendingCount }}</span>
                        </button>
                        <div class="min-w-0">
                            <h1 class="h5 fw-900 m-0 text-truncate">@yield('page_title', 'لوحة بنك الدم')</h1>
                            <div class="small text-muted text-truncate d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-bold text-dark">{{ $shellBank?->name }}</span>
                                <span class="d-none d-md-inline">· <i class="bi bi-bullseye text-wd"></i> {{ $bankCoverageLabel }}</span>
                                @if($shellBank?->city)
                                    <span class="d-none d-xl-inline">· <i class="bi bi-geo-alt-fill text-wd"></i> {{ $shellBank->city->name }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-light border wd-icon-btn js-toggle-sound" title="تفعيل/كتم صوت التنبيهات" aria-label="تفعيل/كتم صوت التنبيهات">
                            <i class="bi bi-volume-up-fill text-wd fs-5"></i>
                        </button>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-light border wd-icon-btn" title="معاينة موقع المرضى" aria-label="معاينة موقع المرضى">
                            <i class="bi bi-globe2 text-wd fs-5"></i>
                        </a>

                        <div class="dropdown">
                            <button class="btn btn-light border wd-notif-btn wd-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="الإشعارات" title="الإشعارات">
                                <i class="bi bi-bell-fill text-wd fs-5"></i>
                                <span id="topNotifBadge" class="wd-nav-badge js-unread-badge {{ $bankUnreadCount <= 0 ? 'd-none' : '' }}">{{ $bankUnreadCount }}</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-start shadow border-0 rounded-4 wd-notif-menu">
                                <div class="d-flex justify-content-between align-items-center px-2 py-2 border-bottom mb-1">
                                    <span class="fw-800 small"><i class="bi bi-bell text-wd ms-1"></i> الإشعارات اللحظية</span>
                                    <button type="button" id="topMarkAllBtn" class="btn btn-link btn-sm p-0 text-decoration-none small fw-bold js-top-mark-all {{ $bankUnreadCount <= 0 ? 'd-none' : '' }}">تحديد الكل كمقروء</button>
                                </div>
                                <div id="topNotifList">
                                    @forelse($bankRecentNotifs as $notif)
                                        <a href="{{ $notif['route'] }}" class="wd-notif-item {{ $notif['is_unread'] ? 'unread' : '' }}">
                                            <span class="ic {{ $notif['type'] }}"><i class="bi {{ $notif['icon'] }}"></i></span>
                                            <div class="flex-grow-1 min-w-0">
                                                <b>{{ $notif['title'] }}</b>
                                                <div class="small text-muted text-truncate">{{ $notif['message'] }}</div>
                                                <small>{{ $notif['time_ago'] }}</small>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="text-center text-muted small py-4">
                                            <i class="bi bi-bell-slash fs-4 d-block mb-1 opacity-50"></i>
                                            لا توجد إشعارات حالياً
                                        </div>
                                    @endforelse
                                </div>
                                <div class="border-top mt-1 pt-2 px-2 pb-1 text-center">
                                    <a href="{{ route('bank.notifications') }}" class="btn btn-sm btn-wd-light w-100 fw-bold">
                                        عرض كل الإشعارات <i class="bi bi-arrow-left ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="dropdown">
                            <button class="btn btn-light border d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" title="إعدادات الحساب وملف البنك">
                                <i class="bi bi-hospital text-wd fs-5"></i>
                                <span class="d-none d-sm-inline small fw-800 text-truncate" style="max-width:185px">{{ $shellBank?->name }}</span>
                                <i class="bi bi-chevron-down small"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-start shadow border-0 rounded-4 p-2" style="min-width:230px">
                                <li><a class="dropdown-item rounded-3 fw-bold py-2" href="{{ route('bank.profile') }}"><i class="bi bi-hospital-fill text-wd ms-2"></i> بيانات البنك والإعدادات</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="{{ route('bank.profile') }}#coverage"><i class="bi bi-bullseye text-wd ms-2"></i> نطاق استقبال الطلبات</a></li>
                                <li><a class="dropdown-item rounded-3 py-2" href="{{ route('bank.pricing') }}"><i class="bi bi-tags-fill text-wd ms-2"></i> الأسعار وشروط المتبرعين</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('bank.logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item rounded-3 text-danger fw-bold py-2">
                                            <i class="bi bi-box-arrow-right ms-2"></i> تسجيل الخروج
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>

            <main class="wd-dash-content">
                <div class="wd-print-header d-none">
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ asset('Site/assets/img/logo.png') }}" alt="وصلة دم" style="width:42px;height:42px;object-fit:contain">
                        <div>
                            <div class="fw-900 fs-6">{{ $shellBank?->name }}</div>
                            <div class="small text-muted">{{ $shellBank?->city?->name }} — {{ $shellBank?->address }} · ت: {{ $shellBank?->phone }}</div>
                        </div>
                    </div>
                    <div class="text-start">
                        <div class="fw-800">@yield('page_title', 'لوحة بنك الدم') — {{ setting()->name ?: 'وصلة دم' }}</div>
                        <div class="small text-muted">{{ now()->format('Y-m-d H:i') }}</div>
                    </div>
                </div>

                <button type="button" class="wd-section-bar d-lg-none mb-3 no-print" data-bs-toggle="offcanvas" data-bs-target="#dashSidebar" aria-controls="dashSidebar">
                    <span class="ic"><i class="bi @yield('page_icon', 'bi-speedometer2')"></i></span>
                    <span class="flex-grow-1 text-start">
                        <small>الصفحة الحالية</small>
                        <b>@yield('page_title', 'لوحة بنك الدم')</b>
                    </span>
                    <span class="wd-section-bar-hint">
                        <span id="mobileSectionBadge" class="badge bg-danger rounded-pill {{ ($bankIncomingCount + $bankPendingCount) <= 0 ? 'd-none' : '' }}">{{ $bankIncomingCount + $bankPendingCount }}</span>
                        كل الأقسام <i class="bi bi-grid-3x3-gap-fill"></i>
                    </span>
                </button>

                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('Site/assets/js/core/toast.js') }}?v={{ filemtime(public_path('Site/assets/js/core/toast.js')) }}"></script>
    <script src="{{ asset('Site/assets/js/core/datatable.js') }}?v={{ filemtime(public_path('Site/assets/js/core/datatable.js')) }}"></script>
    <script src="{{ asset('Site/assets/js/core/animations.js') }}?v={{ filemtime(public_path('Site/assets/js/core/animations.js')) }}"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });
        $(document).on('click', '.js-top-mark-all', function (e) {
            e.stopPropagation();
            $.post({{ Js::from(route('bank.notifications.read-all')) }})
                .done(function (res) {
                    wdToast(res.message);
                    window.location.reload();
                });
        });
    </script>
    @include('Bank.parts.live-poller-js')
    @stack('scripts')
</body>
</html>
