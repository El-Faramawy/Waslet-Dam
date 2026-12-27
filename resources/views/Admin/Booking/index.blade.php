@extends('layouts.admin.app')
@section('page_title')
    مراقبة الحجوزات
@endsection
@section('content')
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
