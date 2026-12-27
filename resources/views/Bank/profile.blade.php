@extends('layouts.bank.app')

@section('title', 'بيانات البنك والنطاق')
@section('page_title', 'بيانات بنك الدم ونطاق استقبال الطلبات')

@section('content')
    @php $coveredIds = $currentBank->coveredCities->pluck('id')->all(); @endphp

    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-info" type="button">1) البيانات الأساسية</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-coverage" type="button">2) نطاق استقبال الطلبات</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-info">
            <div class="wd-panel">
                <form id="infoForm">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">اسم البنك</label><input type="text" name="name" class="form-control" value="{{ $currentBank->name }}" required></div>
                        <div class="col-md-6"><label class="form-label">اسم المستشفى / الجهة</label><input type="text" name="hospital_name" class="form-control" value="{{ $currentBank->hospital_name }}" required></div>
                        <div class="col-md-4">
                            <label class="form-label">المحافظة الرئيسية</label>
                            <select name="city_id" class="form-select">
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" {{ $currentBank->city_id === $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">الهاتف الأساسي</label><input type="text" name="phone" class="form-control" value="{{ $currentBank->phone }}" required></div>
                        <div class="col-md-4"><label class="form-label">ساعات العمل</label><input type="text" name="hours" class="form-control" value="{{ $currentBank->hours }}" required></div>
                        <div class="col-md-8"><label class="form-label">العنوان</label><input type="text" name="address" class="form-control" value="{{ $currentBank->address }}" required></div>
                        <div class="col-md-4"><label class="form-label">هاتف إضافي</label><input type="text" name="phone_alt" class="form-control" value="{{ $currentBank->phone_alt }}"></div>
                        <div class="col-12"><label class="form-label">الشروط العامة للبنك</label><textarea name="terms_text" class="form-control" rows="3">{{ $currentBank->terms_text }}</textarea></div>
                        <div class="col-12"><button type="submit" class="btn btn-wd px-4">حفظ البيانات الأساسية</button></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-coverage">
            <div class="wd-panel">
                <form id="coverageForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">طريقة تحديد النطاق</label>
                            <select name="coverage_mode" class="form-select" id="covMode">
                                <option value="gov" {{ $currentBank->coverage_mode === 'gov' ? 'selected' : '' }}>محافظات محددة (للمستشفيات وسط المدينة)</option>
                                <option value="radius" {{ $currentBank->coverage_mode === 'radius' ? 'selected' : '' }}>نطاق بالكيلومتر (للمستشفيات الطرفية)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نطاق التغطية (كم)</label>
                            <input type="number" min="5" max="500" name="radius_km" class="form-control" value="{{ $currentBank->radius_km }}" required>
                        </div>
                        <div class="col-md-6"><label class="form-label">خط العرض (Latitude)</label><input type="text" name="lat" class="form-control" value="{{ $currentBank->lat }}"></div>
                        <div class="col-md-6"><label class="form-label">خط الطول (Longitude)</label><input type="text" name="lng" class="form-control" value="{{ $currentBank->lng }}"></div>
                        <div class="col-12">
                            <label class="form-label d-block">المحافظات المغطاة (عند اختيار نظام المحافظات)</label>
                            <div class="row g-2">
                                @foreach($cities as $city)
                                    <div class="col-6 col-md-3">
                                        <label class="form-check-label d-flex align-items-center gap-2 border rounded p-2">
                                            <input type="checkbox" class="form-check-input m-0" name="covered_city_ids[]" value="{{ $city->id }}" {{ in_array($city->id, $coveredIds, true) ? 'checked' : '' }}>
                                            <span class="small">{{ $city->name }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12"><button type="submit" class="btn btn-wd px-4">حفظ إعدادات النطاق</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$('#infoForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.profile.info')) }}, $(this).serialize())
        .done(res => wdToast(res.message))
        .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ البيانات'), 'error'));
});
$('#coverageForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.profile.coverage')) }}, $(this).serialize())
        .done(res => wdToast(res.message))
        .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر حفظ النطاق'), 'error'));
});
</script>
@endpush
