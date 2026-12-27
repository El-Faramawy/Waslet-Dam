@extends('layouts.admin.app')
@section('page_title')
    مراقبة الحجوزات
@endsection
@section('content')
    <div class="card mb-3">
        <div class="card-body py-3">
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">حالة الحجز</label>
                    <select id="filter_status" class="form-control form-control-solid select2-filter">
                        <option value="">كل الحالات</option>
                        <option value="pending">قيد الانتظار</option>
                        <option value="accepted">مقبول</option>
                        <option value="done">مكتمل</option>
                        <option value="cancelled">ملغي</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">مصدر الطلب</label>
                    <select id="filter_source" class="form-control form-control-solid select2-filter">
                        <option value="">كل المصادر</option>
                        <option value="direct">حجز مباشر</option>
                        <option value="request">طلب موحّد</option>
                    </select>
                </div>
                <div class="col-md-4 col-sm-8 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">بنك الدم</label>
                    <select id="filter_bank" class="form-control form-control-solid select2-filter">
                        <option value="">كل بنوك الدم</option>
                        @foreach($banks as $bankItem)
                            <option value="{{ $bankItem->id }}">{{ $bankItem->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-4">
                    <button type="button" id="resetBookingFilters" class="btn btn-primary-light btn-block" style="height: 44px; border-radius: 8px;">
                        <i class="fe fe-rotate-ccw ml-1"></i> إعادة ضبط
                    </button>
                </div>
            </div>
        </div>
    </div>

    <x-list.card>
        <x-list.card-header name="مراقبة الحجوزات" :add_button="false" :delete_button="false"></x-list.card-header>
        <x-list.card-body :responsive="true">
            <th class="text-white">كود الحجز</th>
            <th class="text-white">بنك الدم</th>
            <th class="text-white">المريض</th>
            <th class="text-white">المصدر</th>
            <th class="text-white">إجمالي الأكياس</th>
            <th class="text-white">المبلغ</th>
            <th class="text-white">الحالة</th>
            <th class="text-white">تاريخ الإنشاء</th>
            <th class="text-white">عرض</th>
        </x-list.card-body>
    </x-list.card>

    <x-list.modal name="تفاصيل الحجز" :save_button="false" size="modal-lg"></x-list.modal>
@endsection
@push('admin_js')
    <script>
        var columns = [
            {data: 'code', name: 'code'},
            {data: 'bank_name', name: 'bank_name', orderable: false, searchable: false},
            {data: 'patient_name', name: 'patient_name'},
            {data: 'source', name: 'source'},
            {data: 'total_bags', name: 'total_bags'},
            {data: 'total_amount', name: 'total_amount'},
            {data: 'status_badge', name: 'status_badge', orderable: false, searchable: false},
            {data: 'created_formatted', name: 'created_at'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ];

        function originalDataFunc(d) {
            d.status = $('#filter_status').val();
            d.source = $('#filter_source').val();
            d.blood_bank_id = $('#filter_bank').val();
        }

        $(document).on('change', '#filter_status, #filter_source, #filter_bank', function () {
            if (window.table) {
                window.table.ajax.reload();
            }
        });

        $(document).on('click', '#resetBookingFilters', function () {
            $('#filter_status, #filter_source, #filter_bank').each(function () {
                $(this).val('').trigger('change.select2');
                if (typeof syncFilterHighlight === 'function') {
                    syncFilterHighlight($(this));
                }
            });
            if (window.table) {
                window.table.ajax.reload();
            }
        });

        $(document).on('click', '.view', function () {
            var id = $(this).data('id');
            var url = "{{ url('admin/bookings') }}/" + id;
            $('#form-load').html(loader);
            $('#Modal').modal('show');
            $('#form-load').load(url);
        });
    </script>
    @include('layouts.admin.inc.ajax', ['url' => 'bookings'])
@endpush
