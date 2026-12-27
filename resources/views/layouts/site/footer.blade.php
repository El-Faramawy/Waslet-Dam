<footer class="wd-footer" id="contact">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ asset('Site/assets/img/logo.png') }}" class="wd-footer-logo" alt="شعار وصلة دم">
                    <span class="brand">{{ setting()->name ?: 'وصلة دم' }}</span>
                </div>
                <p class="small mb-0">منصة إنسانية تربط المرضى ببنوك الدم والمستشفيات لتسهيل الوصول إلى فصائل الدم والبلازما والكرايو والصفائح بسرعة وأمان.</p>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="text-white fw-bold mb-3">روابط سريعة</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('home') }}">ابحث عن دم</a></li>
                    <li><a href="{{ url('request') }}">طلب عاجل للبنوك</a></li>
                    <li><a href="{{ route('site.contact') }}">تواصل معنا</a></li>
                    <li><a href="{{ url('bank/login') }}">دخول بنوك الدم</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="text-white fw-bold mb-3">للطوارئ والدعم</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li class="d-flex align-items-center gap-2">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', setting()->phone ?: '123') }}" class="text-white text-decoration-none d-inline-flex align-items-center gap-1">
                            <i class="bi bi-telephone-fill text-danger ms-1"></i>
                            <span class="ltr">{{ setting()->phone ?: '123' }}</span>
                        </a>
                        <button type="button" class="wd-copy-btn js-copy-phone" data-copy="{{ setting()->phone ?: '123' }}" title="نسخ الرقم" aria-label="نسخ الرقم">
                            <i class="bi bi-copy"></i>
                        </button>
                    </li>
                    <li><i class="bi bi-envelope-fill text-danger ms-1"></i> <span class="ltr">{{ setting()->email ?: 'help@wasletdam.eg' }}</span></li>
                    <li><i class="bi bi-clock-fill text-danger ms-1"></i> الدعم متاح على مدار 24 ساعة</li>
                </ul>
            </div>
        </div>
        <hr class="my-4">
        <div class="d-flex flex-wrap justify-content-between gap-2 small">
            <span>© {{ date('Y') }} {{ setting()->name ?: 'وصلة دم' }}. جميع الحقوق محفوظة.</span>
        </div>
    </div>
</footer>
