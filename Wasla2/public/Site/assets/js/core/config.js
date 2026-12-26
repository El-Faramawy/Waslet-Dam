/* =========================================================
   وصلة دم | Laravel Integration Config
   ---------------------------------------------------------
   In Laravel Blade, inject initial controller data BEFORE this script:
     <script>
       window.__WD_CONFIG__ = {
         mode: 'api',
         apiBase: '{{ url('/api') }}',
         routes: { home: '{{ route('home') }}', bankDashboard: '{{ route('bank.dashboard') }}' }
       };
       window.__WD_INITIAL_DATA__ = @json($initialData ?? null);
     </script>
   ========================================================= */
(function (window, document) {
  'use strict';

  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var overrides = window.__WD_CONFIG__ || {};

  var defaultEndpoints = {
    // Client Portal (Public / Optional Patient Auth)
    banksIndex:       '/banks',
    bankShow:         '/banks/{id}',
    bookingsStore:    '/bookings',
    requestsStore:    '/requests',
    requestShow:      '/requests/{id}',
    requestSelect:    '/requests/{id}/select',
    requestCancel:    '/requests/{id}/cancel',
    patientLogin:     '/patient/login',
    patientRegister:  '/patient/register',
    patientLogout:    '/patient/logout',
    patientProfile:   '/patient/profile',
    patientDocuments: '/patient/documents',

    // Blood Bank Portal (Protected by Bank Auth Guard)
    bankLogin:        '/bank/login',
    bankLogout:       '/bank/logout',
    bankProfile:      '/bank/profile',
    bankStock:        '/bank/stock',
    bankPricing:      '/bank/pricing',
    bankBookings:     '/bank/bookings',
    bankBookingState: '/bank/bookings/{code}/status',
    bankRequests:     '/bank/requests',
    bankOfferStore:   '/bank/requests/{id}/offer',
    bankOfferWithdraw:'/bank/requests/{id}/offer/withdraw',
    bankReqDecline:   '/bank/requests/{id}/decline',
    bankAnalytics:    '/bank/analytics',
    bankReports:      '/bank/reports',
    bankNotifs:       '/bank/notifications',
    bankNotifsRead:   '/bank/notifications/read'
  };

  var defaultRoutes = {
    home:          'index.html',
    booking:       'booking.html',
    request:       'request.html',
    account:       'account.html',
    bankLogin:     'bank/login.html',
    bankDashboard: 'bank/dashboard.html'
  };

  function merge(a, b) {
    var out = {}, k;
    for (k in a) if (Object.prototype.hasOwnProperty.call(a, k)) out[k] = a[k];
    if (b) for (k in b) if (Object.prototype.hasOwnProperty.call(b, k)) out[k] = b[k];
    return out;
  }

  window.WD_CONFIG = {
    mode: overrides.mode || 'mock', // 'mock' (localStorage demo) | 'api' (Laravel backend)
    apiBase: overrides.apiBase || '/api',
    csrfToken: overrides.csrfToken || (csrfMeta ? csrfMeta.getAttribute('content') : ''),
    endpoints: merge(defaultEndpoints, overrides.endpoints),
    routes: merge(defaultRoutes, overrides.routes),
    initialData: window.__WD_INITIAL_DATA__ || null
  };
})(window, document);
