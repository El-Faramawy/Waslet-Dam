@extends('layouts.bank.app')

@section('title', 'بيانات البنك ونطاق الخدمة')
@section('page_title', 'بيانات البنك ونطاق الخدمة')
@section('page_icon', 'bi-hospital-fill')

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <ul class="nav wd-subtabs mb-4" id="profileSubTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-bank-data-btn" data-bs-toggle="pill" data-bs-target="#tab-info" type="button" role="tab">
                        <i class="bi bi-hospital-fill"></i> بيانات بنك الدم
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-coverage-btn" data-bs-toggle="pill" data-bs-target="#tab-coverage" type="button" role="tab">
                        <i class="bi bi-bullseye"></i> نطاق استقبال الطلبات
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
                    <div class="wd-panel">
                        <h2 class="wd-panel-title mb-1"><i class="bi bi-hospital text-wd ms-1"></i> البيانات الأساسية لبنك الدم</h2>
                        <p class="small text-muted mb-4">هذه البيانات تظهر للمرضى في نتائج البحث وصفحة الحجز المباشر.</p>

                        <form id="infoForm">
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label">اسم بنك الدم</label><input type="text" name="name" class="form-control" value="{{ $currentBank->name }}" required></div>
                                <div class="col-md-6"><label class="form-label">المستشفى / المركز التابع له</label><input type="text" name="hospital_name" class="form-control" value="{{ $currentBank->hospital_name }}" required></div>
                                <div class="col-md-4">
                                    <label class="form-label">المحافظة الرئيسية</label>
                                    <select name="city_id" class="form-select">
                                        @foreach($cities as $city)
                                            <option value="{{ $city->id }}" {{ $currentBank->city_id === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-8"><label class="form-label">العنوان الدقيق</label><input type="text" name="address" class="form-control" value="{{ $currentBank->address }}" required></div>
                                <div class="col-md-4"><label class="form-label">رقم التواصل الأساسي</label><input type="tel" name="phone" class="form-control text-end" dir="ltr" value="{{ $currentBank->phone }}" required></div>
                                <div class="col-md-4"><label class="form-label">رقم طوارئ / خط ساخن (اختياري)</label><input type="tel" name="phone_alt" class="form-control text-end" dir="ltr" value="{{ $currentBank->phone_alt }}"></div>
                                <div class="col-md-4"><label class="form-label">ساعات العمل</label><input type="text" name="hours" class="form-control" value="{{ $currentBank->hours }}" required></div>
                                <div class="col-md-6"><label class="form-label">البريد الإلكتروني للحساب</label><input type="email" class="form-control text-end bg-light" dir="ltr" value="{{ $currentBank->email }}" readonly></div>
                                <div class="col-md-6"><label class="form-label">كود بنك الدم (للدخول)</label><input type="text" class="form-control text-end bg-light font-monospace" dir="ltr" value="{{ $currentBank->code }}" readonly></div>
                                <div class="col-12"><label class="form-label">الشروط العامة لبنك الدم</label><textarea name="terms_text" class="form-control" rows="3">{{ $currentBank->terms_text }}</textarea></div>
                                <div class="col-12 pt-2"><button type="submit" class="btn btn-wd px-5 py-2"><i class="bi bi-save ms-1"></i> حفظ بيانات بنك الدم</button></div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-coverage" role="tabpanel">
                    <div class="wd-panel">
                        <h2 class="wd-panel-title mb-1"><i class="bi bi-bullseye text-wd ms-1"></i> إعدادات نطاق استقبال الطلبات الجديدة</h2>
                        <p class="small text-muted mb-4">حدد ما إذا كان بنك الدم في مركز مدينة (يختار محافظات محددة) أو في أطراف المدينة (يختار نطاقاً بالكيلومتر مثل 100 كم حول المستشفى).</p>

                        <form id="coverageForm">
                            <div class="wd-mode-switch mb-3">
                                <div>
                                    <input type="radio" class="btn-check" name="coverage_mode" id="covModeGov" value="gov" {{ ! $isRadius ? 'checked' : '' }}>
                                    <label class="wd-mode-card p-3" for="covModeGov">
                                        <span class="ic"><i class="bi bi-building"></i></span>
                                        <span>
                                            <b>مدينة / محافظة محددة</b>
                                            <small>مناسب للمستشفيات داخل مركز المدينة</small>
                                        </span>
                                    </label>
                                </div>
                                <div>
                                    <input type="radio" class="btn-check" name="coverage_mode" id="covModeRadius" value="radius" {{ $isRadius ? 'checked' : '' }}>
                                    <label class="wd-mode-card p-3" for="covModeRadius">
                                        <span class="ic"><i class="bi bi-radar"></i></span>
                                        <span>
                                            <b>نطاق بالكيلومتر حول البنك</b>
                                            <small>مناسب للمستشفيات المتطرفة خارج المركز (مثال: 100 كم)</small>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div id="covGovPanel" class="p-3 rounded-4 border bg-light mb-3 {{ $isRadius ? 'd-none' : '' }}">
                                <label class="form-label small fw-bold mb-2">اختر المحافظات التي يغطيها بنك الدم (واحدة أو أكثر)</label>
                                <div class="wd-check-grid">
                                    @foreach($cities as $city)
                                        <label class="wd-check-chip">
                                            <input type="checkbox" name="covered_city_ids[]" value="{{ $city->id }}" {{ in_array($city->id, $coveredIds, true) ? 'checked' : '' }}>
                                            <span>{{ $city->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div id="covRadiusPanel" class="p-3 rounded-4 border bg-light mb-3 {{ ! $isRadius ? 'd-none' : '' }}">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-bold" for="covRadiusKm">نطاق التغطية بالكيلومتر (5 - 500 كم)</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <input type="range" class="form-range flex-grow-1" id="covRadiusRange" min="5" max="300" step="5" value="{{ min(300, (int) ($currentBank->radius_km ?: 100)) }}">
                                            <input type="number" name="radius_km" class="form-control form-control-sm text-center fw-bold" id="covRadiusKm" min="5" max="500" value="{{ (int) ($currentBank->radius_km ?: 100) }}" style="width:86px" required>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary js-radius-preset" data-km="25">25 كم</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary js-radius-preset" data-km="50">50 كم</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary js-radius-preset" data-km="100">100 كم</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary js-radius-preset" data-km="150">150 كم</button>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label small fw-bold" for="profLat">خط العرض (lat)</label>
                                        <input type="number" step="any" name="lat" id="profLat" class="form-control form-control-sm text-end" dir="ltr" value="{{ $currentBank->lat }}">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label small fw-bold" for="profLng">خط الطول (lng)</label>
                                        <input type="number" step="any" name="lng" id="profLng" class="form-control form-control-sm text-end" dir="ltr" value="{{ $currentBank->lng }}">
                                    </div>
                                    <div class="col-12">
                                        <button type="button" class="btn btn-sm btn-wd-outline" id="profGpsBtn">
                                            <i class="bi bi-geo-alt-fill ms-1"></i> تحديد موقع المستشفى الحالي (GPS)
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-wd px-5 py-2"><i class="bi bi-save ms-1"></i> حفظ إعدادات النطاق</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.profile-js')
@endpush
