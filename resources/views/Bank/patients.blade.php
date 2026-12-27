@extends('layouts.bank.app')

@section('title', 'العملاء المسجلون')
@section('page_title', 'العملاء المسجلون والأمراض المزمنة')
@section('page_icon', 'bi-people-fill')

@section('content')
    <div class="wd-panel mb-3 no-print">
        <div class="wd-filter-toolbar">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label for="patType" class="form-label">الفصيلة</label>
                    <select class="form-select form-select-sm w-100" id="patType" aria-label="فلتر الفصيلة">
                        <option value="all">كل الفصائل</option>
                        @foreach($bloodTypes as $type)
                            <option value="{{ $type }}" {{ $bloodType === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                    <label for="patChronic" class="form-label">الحالة الصحية / الأمراض المزمنة</label>
                    <select class="form-select form-select-sm w-100" id="patChronic" aria-label="فلتر الأمراض المزمنة">
                        <option value="all">كل الحالات الصحية</option>
                        <option value="any_chronic">أصحاب الأمراض المزمنة فقط</option>
                        @foreach($conditions as $condition)
                            <option value="cond_{{ $condition->id }}">{{ $condition->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-5 d-flex flex-wrap justify-content-md-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border d-none" id="resetPatFilters">
                        <i class="bi bi-arrow-counterclockwise ms-1"></i> إعادة ضبط
                    </button>
                    <a href="{{ route('bank.patients.export') }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-spreadsheet-fill ms-1"></i> تصدير Excel (CSV)
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-wd-outline">
                        <i class="bi bi-printer-fill ms-1"></i> طباعة
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-people-fill"></i></div><div><div class="v">{{ number_format($kpis['total_registered']) }}</div><div class="l">إجمالي العملاء المسجلين</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic"><i class="bi bi-heart-pulse-fill"></i></div><div><div class="v">{{ number_format($kpis['chronic_count']) }}</div><div class="l">حالات أمراض مزمنة</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#FFF4E0;color:#E08A00"><i class="bi bi-droplet-fill"></i></div><div><div class="v">{{ number_format($kpis['total_bags']) }}</div><div class="l">وحدات مسلّمة لهم</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#E7F6EE;color:#1B8A5A"><i class="bi bi-cash-coin"></i></div><div><div class="v">{{ number_format($kpis['total_amount']) }}</div><div class="l">إجمالي المدفوعات (ج.م)</div></div></div></div>
    </div>

    <div class="wd-panel">
        <div class="mb-3">
            <h2 class="wd-panel-title"><i class="bi bi-people-fill text-wd ms-1"></i> سجل العملاء المسجلين والأمراض المزمنة</h2>
            <small class="text-muted">متابعة المرضى المسجلين المتعاملين مع بنك الدم وحالاتهم المزمنة ومسحوباتهم ومدفوعاتهم</small>
        </div>
        <div id="patientsDT"></div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.patients-js')
@endpush
