@extends('layouts.site.app')

@section('title', (setting()->name ?: 'وصلة دم') . ' | ابحث عن فصيلة الدم أو المشتقات في أقرب بنك دم')
@section('body_attrs', 'data-bs-spy="scroll" data-bs-target="#mainNav" data-bs-offset="90"')

@section('content')
    @include('layouts.site.navbar')

    <header class="wd-hero" id="hero">
        <div class="wd-orb o1" aria-hidden="true"></div>
        <div class="wd-orb o2" aria-hidden="true"></div>
        <svg class="wd-ecg-svg" viewBox="0 0 1200 70" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,38 L220,38 L242,38 L256,14 L272,62 L288,6 L306,48 L322,38 L580,38 L602,38 L616,14 L632,62 L648,6 L666,48 L682,38 L940,38 L962,38 L976,14 L992,62 L1008,6 L1026,48 L1042,38 L1200,38" />
        </svg>

        <div class="container position-relative" style="z-index:2">
            <div class="row align-items-center g-4 g-lg-5 mb-4 mb-lg-5">
                <div class="col-lg-7 text-center text-lg-start">
                    <div class="mb-3">
                        <span class="wd-live-badge">
                            <span class="wd-live-tag"><span class="dot"></span> مباشر</span>
                            <span>أرصدة محدثة لحظياً من بنوك الدم والمستشفيات</span>
                        </span>
                    </div>

                    <h1 class="wd-hero-title mb-3">
                        <span class="wd-title-main">قطرة منك.. <span class="wd-grad-text">حياة لغيرك</span></span>
                        <span class="wd-title-sub">اعثر على الدم أو البلازما أو الكرايو أو الصفائح في دقائق</span>
                    </h1>

                    <p class="wd-hero-lead mx-auto mx-lg-0 mb-4">
                        اختر المشتق والفصيلة، وابحث مباشرة في أقرب بنك دم أو أرسل طلباً موحّداً لكل البنوك المتاحة لتستقبل عروض القبول وتختار الأنسب.
                    </p>

                    <div class="wd-trust-grid mx-auto mx-lg-0">
                        <div class="wd-trust-item">
                            <i class="bi bi-lightning-charge-fill"></i>
                            <div><b>محدث لحظياً</b><small>أرصدة حية ومباشرة</small></div>
                        </div>
                        <div class="wd-trust-item">
                            <i class="bi bi-patch-check-fill"></i>
                            <div><b>حجز موثّق رسمياً</b><small>بكود استلام فوري</small></div>
                        </div>
                        <div class="wd-trust-item">
                            <i class="bi bi-heart-pulse-fill"></i>
                            <div><b>دعم طوارئ 24/7</b><small>دم وبلازما وكرايو وصفائح</small></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="wd-brand-showcase">
                        <span class="wd-orbit-ring" aria-hidden="true"></span>
                        <span class="wd-stage-disc" aria-hidden="true"></span>
                        <span class="wd-aura" aria-hidden="true"></span>
                        <span class="wd-ring" aria-hidden="true"></span>
                        <span class="wd-ring r2" aria-hidden="true"></span>
                        <img src="{{ asset('Site/assets/img/logo.png') }}" class="wd-hero-logo-lg" alt="شعار وصلة دم">
                        <div class="wd-float-badge b1">
                            <span class="b-ic"><i class="bi bi-droplet-fill"></i></span>
                            <span><b>8 فصائل · {{ $products->count() }} مشتقات</b><small>دم وبلازما وكرايو وصفائح</small></span>
                        </div>
                        <div class="wd-float-badge b2">
                            <span class="b-ic ok"><i class="bi bi-hospital-fill"></i></span>
                            <span><b>{{ $summary['banks_count'] }} بنك دم معتمد</b><small>ربط مباشر بالبنوك</small></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-xl-10">
                    <form class="wd-search-card wd-reveal" id="searchForm" novalidate>
                        <div class="row g-4">
                            <div class="col-12">
                                <div class="wd-mode-switch" role="radiogroup" aria-label="طريقة الطلب">
                                    <div>
                                        <input type="radio" class="btn-check" name="orderMode" id="modeDirect" value="direct" checked>
                                        <label class="wd-mode-card" for="modeDirect">
                                            <span class="ic"><i class="bi bi-search"></i></span>
                                            <span>
                                                <b>بحث وحجز مباشر من بنك محدد</b>
                                                <small>اختر البنك الأنسب من النتائج وقارن الأرصدة والأسعار واحجز فوراً</small>
                                            </span>
                                        </label>
                                    </div>
                                    <div>
                                        <input type="radio" class="btn-check" name="orderMode" id="modeBroadcast" value="broadcast">
                                        <label class="wd-mode-card" for="modeBroadcast">
                                            <span class="tag">جديد</span>
                                            <span class="ic"><i class="bi bi-broadcast"></i></span>
                                            <span>
                                                <b>طلب موحّد لكل البنوك القريبة (مثل أوبر)</b>
                                                <small>أرسل طلباً واحداً لبنوك الدم المتوفر لديها، وقارن عروض القبول واختر الأنسب</small>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="wd-step-title justify-content-between flex-wrap">
                                    <span class="d-flex align-items-center gap-2"><span class="num">1</span> ماذا تحتاج؟</span>
                                    <small class="text-muted fw-semibold d-none d-sm-inline">دم كامل، بلازما، كرايو، أو صفائح دموية</small>
                                </div>
                                <div class="wd-products" id="productGrid" role="radiogroup" aria-label="نوع المشتق">
                                    @foreach($products as $index => $product)
                                        <div>
                                            <input type="radio" class="btn-check js-product" name="product"
                                                   id="prod-{{ $product->code }}" value="{{ $product->code }}"
                                                   data-unit="{{ $product->unit }}"
                                                   {{ $index === 0 ? 'checked' : '' }}>
                                            <label class="wd-product-btn" for="prod-{{ $product->code }}">
                                                <i class="bi {{ $product->icon }}"></i>
                                                <span class="pl">{{ $product->short_label }}</span>
                                                <span class="pe">{{ $product->label_en }}</span>
                                                <span class="pc {{ ($summary['product_totals'][$product->code] ?? 0) === 0 ? 'zero' : '' }}">
                                                    {{ ($summary['product_totals'][$product->code] ?? 0) > 0 ? number_format($summary['product_totals'][$product->code]) . ' ' . $product->unit . ' متاح' : 'غير متوفر' }}
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="col-12" id="searchFiltersCol">
                                <div class="wd-step-title"><span class="num">2</span> طريقة البحث</div>
                                <div class="d-flex flex-wrap gap-2 wd-filters align-items-center" role="group" aria-label="فلاتر البحث">
                                    <input type="radio" class="btn-check" name="filter" id="fNearest" value="nearest" checked>
                                    <label class="btn" for="fNearest"><i class="bi bi-geo-alt-fill"></i> الأقرب</label>
                                    <input type="radio" class="btn-check" name="filter" id="fAll" value="all">
                                    <label class="btn" for="fAll"><i class="bi bi-grid-fill"></i> الكل</label>
                                    <input type="radio" class="btn-check" name="filter" id="fGov" value="gov">
                                    <label class="btn" for="fGov"><i class="bi bi-map-fill"></i> حسب المحافظة</label>
                                    <select class="form-select flex-grow-1" id="govSelect" style="min-width: 170px; max-width: 100%; width: auto" aria-label="اختر المحافظة">
                                        <option value="">اختر المحافظة...</option>
                                        @foreach($cities as $city)
                                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-12 d-none" id="broadcastHint">
                                <div class="p-3 rounded-4 bg-wd-soft small fw-bold text-dark d-flex align-items-center gap-2">
                                    <i class="bi bi-info-circle-fill text-wd fs-5 flex-shrink-0"></i>
                                    <span>في الخطوة التالية ستحدد المحافظة أو موقعك عبر GPS وترفع المستندات، ليصل طلبك فوراً لكل بنوك الدم المتوفر لديها الطلب وتغطي نطاقك.</span>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="wd-step-title justify-content-between">
                                    <span class="d-flex align-items-center gap-2"><span class="num" id="typeStepNum">3</span> اختر فصيلة الدم المطلوبة</span>
                                    <small class="text-muted fw-semibold d-none d-sm-inline">الرقم أسفل الفصيلة = إجمالي الأكياس المتاحة</small>
                                </div>
                                <div class="wd-types" id="typeGrid" role="radiogroup" aria-label="فصيلة الدم">
                                    @foreach($bloodTypes as $index => $bloodType)
                                        <div>
                                            <input type="radio" class="btn-check js-type" name="blood_type"
                                                   id="bt-{{ $index }}" value="{{ $bloodType }}"
                                                   {{ $bloodType === 'A+' ? 'checked' : '' }}>
                                            <label class="wd-type-btn w-100" for="bt-{{ $index }}" data-type="{{ $bloodType }}">
                                                <span class="t">{{ $bloodType }}</span>
                                                <span class="c js-type-count {{ ($summary['availability'][$summary['first_code']][$bloodType] ?? 0) === 0 ? 'zero' : '' }}">
                                                    {{ ($summary['availability'][$summary['first_code']][$bloodType] ?? 0) > 0 ? number_format($summary['availability'][$summary['first_code']][$bloodType]) . ' ' . $summary['first_unit'] : 'غير متوفر' }}
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-wd w-100 wd-search-btn" id="searchBtn">
                                    <i class="bi bi-search ms-1"></i> ابحث عن بنوك الدم المتاحة
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <section class="wd-stats">
        <div class="container">
            <div class="row g-3">
                <div class="col-6 col-md-4"><x-stat-card icon="bi-hospital" :value="number_format($summary['banks_count'])" label="بنك دم ومستشفى" /></div>
                <div class="col-6 col-md-4"><x-stat-card icon="bi-droplet-fill" :value="number_format($summary['blood_units'])" label="كيس دم متاح" /></div>
                <div class="col-12 col-md-4"><x-stat-card icon="bi-moisture" :value="number_format($summary['other_units'])" label="بلازما وكرايو وصفائح متاحة" /></div>
            </div>
        </div>
    </section>

    <section class="wd-section" id="results">
        <div class="container">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="wd-section-title mb-1">بنوك الدم المتاحة</h2>
                    <p class="wd-section-sub mb-0">نعرض فقط الأماكن التي تتوفر بها الفصيلة المختارة حالياً</p>
                </div>
            </div>

            <div class="wd-results-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 d-none" id="resultsHead">
                <div class="d-flex flex-wrap align-items-center gap-2" id="resultsSummary"></div>
                <div class="d-flex align-items-center gap-2">
                    <label for="sortSelect" class="small text-muted fw-bold text-nowrap">ترتيب حسب</label>
                    <select class="form-select form-select-sm" id="sortSelect" style="width: auto">
                        <option value="distance">الأقرب مسافة</option>
                        <option value="qty">الأكثر توفراً</option>
                        <option value="price">الأقل سعراً</option>
                    </select>
                </div>
            </div>

            <div class="row g-4" id="resultsGrid">
                <div class="col-12">
                    <div class="wd-empty">
                        <div class="ic"><i class="bi bi-search-heart"></i></div>
                        <h3 class="h5 fw-800">ابدأ البحث الآن</h3>
                        <p class="text-muted mb-0">اختر نوع المشتق وفصيلة الدم ثم اضغط «ابحث عن بنوك الدم المتاحة».</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="wd-section wd-how" id="how">
        <div class="container">
            <div class="text-center mb-5">
                <span class="wd-pill mb-2">بخطوات بسيطة</span>
                <h2 class="wd-section-title">كيف تعمل «وصلة دم»؟</h2>
                <p class="wd-section-sub">من البحث حتى استلام الكيس.. كل شيء في مكان واحد</p>
            </div>
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3"><div class="wd-how-card"><div class="ic"><span>1</span><i class="bi bi-droplet-half"></i></div><h4>اختر الفصيلة</h4><p>حدد المشتق المطلوب ثم اختر الفصيلة.</p></div></div>
                <div class="col-sm-6 col-lg-3"><div class="wd-how-card"><div class="ic"><span>2</span><i class="bi bi-geo-alt"></i></div><h4>اعثر على الأقرب</h4><p>نعرض لك بنوك الدم المتاحة مرتبة حسب المسافة أو المحافظة.</p></div></div>
                <div class="col-sm-6 col-lg-3"><div class="wd-how-card"><div class="ic"><span>3</span><i class="bi bi-calendar2-check"></i></div><h4>احجز فوراً</h4><p>احجز عدد الأكياس المطلوبة واحصل على كود حجز في ثوانٍ.</p></div></div>
                <div class="col-sm-6 col-lg-3"><div class="wd-how-card"><div class="ic"><span>4</span><i class="bi bi-heart-pulse"></i></div><h4>استلم وأنقذ حياة</h4><p>توجّه لبنك الدم بكود الحجز أو أحضر متبرعاً بديلاً.</p></div></div>
            </div>
        </div>
    </section>

    @include('layouts.site.footer')
@endsection

@push('scripts')
    @include('Site.parts.index-js')
@endpush
