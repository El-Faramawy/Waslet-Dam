@extends('layouts.bank.app')

@section('title', 'العملاء المسجلون')
@section('page_title', 'سجل العملاء المسجلين والأمراض المزمنة')

@section('content')
    <form method="GET" action="{{ route('bank.patients') }}" class="wd-panel mb-3 no-print">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-4">
                <label class="form-label small fw-bold">الفصيلة</label>
                <select name="blood_type" class="form-select form-select-sm" style="min-width:130px" onchange="this.form.submit()">
                    <option value="">كل الفصائل</option>
                    @foreach($bloodTypes as $type)
                        <option value="{{ $type }}" {{ $bloodType === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-8 text-end">
                <a href="{{ route('bank.patients.export') }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-file-earmark-excel ms-1"></i> تصدير CSV
                </a>
                <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-printer ms-1"></i> طباعة
                </button>
            </div>
        </div>
    </form>

    <div class="wd-panel">
        <div class="table-responsive" style="overflow-x:auto">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>الفصيلة</th>
                        <th>المحافظة</th>
                        <th>الأمراض المزمنة</th>
                        <th>عدد الطلبات</th>
                        <th>الأكياس المسلّمة</th>
                        <th>الإجمالي (ج)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($patients as $patient)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $patient->name }}</div>
                                <div class="small text-muted font-monospace" dir="ltr">{{ $patient->phone }}</div>
                            </td>
                            <td><span class="badge bg-danger">{{ $patient->blood_type ?? '-' }}</span></td>
                            <td>{{ $patient->city?->name ?? '-' }}</td>
                            <td class="small">{{ $patient->chronicConditions->pluck('label')->implode('، ') ?: '-' }}</td>
                            <td>{{ (int) ($patient->bank_bookings_count ?? 0) }}</td>
                            <td>{{ (int) ($patient->bank_total_bags ?? 0) }}</td>
                            <td>{{ number_format((int) ($patient->bank_total_amount ?? 0)) }} ج</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">لا يوجد عملاء مسجلون تعاملوا مع هذا البنك بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3 no-print">{{ $patients->links() }}</div>
    </div>
@endsection
