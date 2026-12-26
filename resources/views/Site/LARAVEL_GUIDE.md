# دليل الربط مع Laravel Backend | Waslet Dam

تم تنظيم المشروع بفصل كامل بين **بوابة المرضى (Client Portal)** و**لوحة تحكم بنوك الدم (Bank Portal)** مع طبقة إعدادات وخدمات موحّدة لتسهيل تحويله إلى Laravel Blade + Controllers + JSON API بدون إعادة كتابة الواجهة.

---

## 1. هيكل الملفات الحالي وما يقابله في Laravel

| المسار الحالي | المقابل في Laravel |
|---|---|
| `index.html`, `booking.html`, `request.html`, `account.html` | `resources/views/client/*.blade.php` (تمتد من `layouts/client.blade.php`) |
| `bank/login.html`, `bank/dashboard.html` | `resources/views/bank/*.blade.php` (تمتد من `layouts/bank.blade.php`) |
| `assets/css/style.css` | `public/assets/css/style.css` (مشترك + بوابة المرضى) |
| `assets/css/bank-dashboard.css` | `public/assets/css/bank-dashboard.css` (مخصّص للوحة بنك الدم فقط) |
| `assets/js/core/config.js` | إعدادات الـ API والـ CSRF والمسارات (`window.WD_CONFIG`) |
| `assets/js/core/api.js` | طبقة الاتصال (`window.WDService`) — تبدّل بين `mock` و`api` |
| `assets/js/core/data.js` | بيانات تجريبية (تُستبدل أو تُلغى عند تفعيل `mode: 'api'`) |
| `assets/js/core/ui.js`, `animations.js` | أدوات واجهة مشتركة (رفع الصور، تنبيهات، حركات) |
| `assets/js/client/*.js` | منطق صفحات المريض فقط (`home`, `booking`, `request`, `account`) |
| `assets/js/bank/*.js` | منطق بوابة بنك الدم فقط (`auth`, `dashboard`, `analytics`) |

---

## 2. كيفية حقن البيانات من Laravel Controller في Blade

في أي ملف Blade (مثلاً `resources/views/bank/dashboard.blade.php`)، استبدل تعليق `<!-- Laravel Blade hook -->` قبل `config.js` بهذا الكود:

```blade
<meta name="csrf-token" content="{{ csrf_token() }}">

<script>
  window.__WD_CONFIG__ = {
    mode: 'api',
    apiBase: '{{ url('/api') }}',
    routes: {
      home: '{{ route('home') }}',
      bankLogin: '{{ route('bank.login') }}',
      bankDashboard: '{{ route('bank.dashboard') }}'
    }
  };
  window.__WD_INITIAL_DATA__ = @json($initialData);
</script>
```

طبقة `WD_CONFIG` تقرأ تلقائياً `meta[name="csrf-token"]` وترسلها في `X-CSRF-TOKEN` مع كل طلب `POST / PUT / PATCH / DELETE` عبر `WDService`.

---

## 3. الـ Controllers والـ Endpoints المقترحة في Laravel

### بوابة المرضى (`routes/api.php` — Public / `auth:patient`)
| Endpoint | Controller | الوظيفة |
|---|---|---|
| `GET /api/banks` | `Client\BankController@index` | قائمة البنوك المتاحة + الأرصدة + خيارات التسعير لكل مشتق |
| `GET /api/banks/{id}` | `Client\BankController@show` | تفاصيل بنك واحد وشروطه |
| `POST /api/bookings` | `Client\BookingController@store` | إنشاء حجز مباشر متعدد المشتقات + خصم الرصيد + حفظ المستندات بـ SHA-256 لمنع التكرار |
| `POST /api/requests` | `Client\RequestController@store` | إنشاء طلب موحّد (مثل أوبر) وإرسال إشعارات للبنوك المطابقة للنطاق والرصيد |
| `GET /api/requests/{id}` | `Client\RequestController@show` | متابعة حالة الطلب وعروض البنوك الموافقة |
| `POST /api/requests/{id}/select` | `Client\RequestController@selectOffer` | اختيار عرض بنك واحد + خيار كل مشتق وتأكيد الحجز |
| `POST /api/requests/{id}/cancel` | `Client\RequestController@cancel` | إلغاء الطلب |
| `POST /api/patient/login` / `register` / `logout` | `Client\AuthController` | تسجيل دخول/إنشاء حساب مريض اختياري |
| `PUT /api/patient/profile` | `Client\ProfileController@update` | حفظ البيانات الشخصية والأمراض المزمنة والمشتقات المعتادة |
| `POST /api/patient/documents` | `Client\DocumentController@store` | حفظ صورة البطاقة/التقرير مرة واحدة ببصمة `sha256` |

### بوابة بنوك الدم (`routes/api.php` — Middleware `auth:bank`)
| Endpoint | Controller | الوظيفة |
|---|---|---|
| `POST /api/bank/login` / `logout` | `Bank\AuthController` | دخول وخروج بنك الدم |
| `GET /api/bank/analytics` | `Bank\AnalyticsController@index` | الإحصائيات والرسوم البيانية والماليات وأعلى 10 مسجلين (`?range=day\|week\|month\|year\|all\|custom&from=&to=`) |
| `GET /api/bank/reports` | `Bank\ReportController@index` | التقارير المفصلة مع فلاتر (`kind`, `type`, `status`, `customerType`) |
| `PATCH / PUT /api/bank/stock` | `Bank\InventoryController@update` | تعديل الرصيد لحظياً (`+`/`-` أو رقم مباشر) |
| `PUT /api/bank/pricing` | `Bank\PricingController@update` | حفظ `productTiers`, `typeRules`, `termPresets`, `typePrices` |
| `PUT /api/bank/profile` | `Bank\ProfileController@update` | حفظ بيانات البنك ونطاق الخدمة (`mode: gov\|radius`, `govs`, `radiusKm`, `lat`, `lng`) |
| `GET /api/bank/bookings` & `PATCH /api/bank/bookings/{code}/status` | `Bank\BookingController` | عرض الحجوزات وتغيير الحالة (`accepted`, `done`, `cancelled`) |
| `GET /api/bank/requests` & `POST .../offer` / `decline` | `Bank\RequestController` | عرض الطلبات الجديدة وإرسال العروض التفصيلية لكل مشتق |
| `GET /api/bank/notifications` & `POST .../read` | `Bank\NotificationController` | الإشعارات اللحظية (يمكن ربطها بـ Laravel Echo / Pusher) |

---

## 4. شكل JSON المتوقع لـ `GET /api/bank/analytics`
```json
{
  "kpis": {
    "totalOrders": 23,
    "activeOrders": 22,
    "doneOrders": 20,
    "pendingOrders": 2,
    "cancelledOrders": 1,
    "completionRate": 87,
    "totalBags": 54,
    "deliveredBags": 48,
    "totalDonors": 64,
    "registeredPatientsCount": 12,
    "avgOrderValue": 4200
  },
  "financials": {
    "collected": 86400,
    "expected": 9200,
    "cancelled": 5000,
    "totalActive": 95600,
    "noDonor": 55500,
    "withDonor": 40100
  },
  "series": [
    { "key": "2026-12", "label": "ديسمبر 2026", "revenue": 42000, "orders": 11, "bags": 24 }
  ],
  "byKind": [
    { "kind": "blood", "bags": 28, "orders": 12, "revenue": 46200, "stock": 51 }
  ],
  "byType": [
    { "type": "A+", "bags": 10, "orders": 5, "revenue": 18000 }
  ],
  "topRegistered": [
    {
      "patient": { "id": "p1", "name": "أحمد محمود", "phone": "01000000000", "bloodType": "B+", "chronic": ["thalassemia"] },
      "orders": 3,
      "bags": 9,
      "totalSpent": 9000,
      "donors": 24,
      "lastAt": 1797930000000
    }
  ],
  "bookings": []
}
```
