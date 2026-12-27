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
    <link rel="stylesheet" href="{{ asset('Site/assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('Site/assets/css/bank-dashboard.css') }}">
    @stack('styles')
</head>
<body>
    @php
        $activeBank = $shellBank ?? bank()->user();
        $unreadCount = (int) ($bankUnreadCount ?? 0);
        $pendingCount = (int) ($bankPendingCount ?? 0);
    @endphp
    <div class="wd-dash-shell">
        <aside class="offcanvas-lg offcanvas-start wd-sidebar" tabindex="-1" id="dashSidebar" aria-label="القائمة الجانبية">
            <div class="p-3 d-flex flex-column h-100">
                <a href="{{ route('bank.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none mb-3 px-1">
                    <img src="{{ asset('Site/assets/img/logo.png') }}" style="width:40px;height:40px;object-fit:contain" alt="وصلة دم">
                    <div class="min-w-0">
                        <div class="fw-900 text-dark lh-sm text-truncate" style="max-width:165px">{{ $activeBank?->name ?: 'بنك الدم' }}</div>
                        <small class="text-muted">بوابة بنك الدم</small>
                    </div>
                </a>

                <nav class="nav flex-column gap-1 flex-grow-1">
                    <x-bank.sidebar-link route="bank.dashboard" icon="bi-speedometer2" label="الرئيسية والإحصائيات" />
                    <x-bank.sidebar-link route="bank.inventory" icon="bi-box-seam" label="إدارة الرصيد" />
                    <x-bank.sidebar-link route="bank.requests" icon="bi-broadcast" label="الطلبات الجديدة" />
                    <x-bank.sidebar-link route="bank.bookings" icon="bi-calendar2-check" label="الحجوزات" :badge="$pendingCount" badge-class="bg-warning text-dark" />
                    <x-bank.sidebar-link route="bank.patients" icon="bi-people" label="العملاء المسجلون" />
                    <x-bank.sidebar-link route="bank.reports" icon="bi-file-earmark-bar-graph" label="التقارير المفصلة" />
                    <x-bank.sidebar-link route="bank.pricing" icon="bi-tags" label="الأسعار والشروط" />
                    <x-bank.sidebar-link route="bank.profile" icon="bi-building-gear" label="بيانات البنك والنطاق" />
                    <x-bank.sidebar-link route="bank.notifications" icon="bi-bell" label="الإشعارات" :badge="$unreadCount" badge-class="bg-danger" data-badge-class="js-unread-badge" />
                    <x-bank.sidebar-link route="bank.contact" icon="bi-headset" label="الدعم والتواصل" />
                </nav>

                <div class="pt-3 border-top mt-3">
                    <form method="POST" action="{{ route('bank.logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-box-arrow-right ms-1"></i> تسجيل الخروج
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="wd-dash-main">
            <header class="wd-dash-topbar d-flex justify-content-between align-items-center px-3 py-2 bg-white border-bottom no-print">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#dashSidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <h1 class="h6 fw-900 mb-0">@yield('page_title', 'لوحة بنك الدم')</h1>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="معاينة صفحة المرضى">
                        <i class="bi bi-globe"></i>
                    </a>
                    <a href="{{ route('bank.notifications') }}" class="btn btn-sm btn-light position-relative" title="الإشعارات">
                        <i class="bi bi-bell-fill"></i>
                        @if($unreadCount > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger js-unread-badge">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('bank.profile') }}" class="btn btn-sm btn-light fw-bold">
                        <i class="bi bi-hospital ms-1"></i> {{ $activeBank?->code }}
                    </a>
                </div>
            </header>

            <main class="wd-dash-content p-3 p-md-4">
                <div class="wd-print-header d-none mb-3">
                    <strong>{{ $activeBank?->name }}</strong> — {{ $activeBank?->hospital_name }}
                    <span class="float-start">{{ now()->format('Y-m-d H:i') }}</span>
                </div>
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('Site/assets/js/core/toast.js') }}"></script>
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
