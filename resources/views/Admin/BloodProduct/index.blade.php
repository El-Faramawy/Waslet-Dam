@extends('layouts.admin.app')
@section('page_title')
    المشتقات الدموية
@endsection
@section('content')
    <x-list.card>
        <x-list.card-header name="المشتقات الدموية" :add_button="true" :delete_button="true"></x-list.card-header>
        <x-list.card-body :responsive="true">
            <th class="text-white"><input type="checkbox" id="master"></th>
            <th class="text-white">الكود</th>
            <th class="text-white">الاسم بالعربية</th>
            <th class="text-white">الاسم بالإنجليزية</th>
            <th class="text-white">الوحدة</th>
            <th class="text-white">السعر الأساسي</th>
            <th class="text-white">الترتيب</th>
            <th class="text-white">الحالة</th>
            <th class="text-white">تحكم</th>
        </x-list.card-body>
    </x-list.card>

    <x-list.modal name="المشتقات الدموية" :save_button="true" size="modal-lg"></x-list.modal>
@endsection
@push('admin_js')
    <script>
        var columns = [
            {data: 'checkbox', name: 'checkbox', orderable: false, searchable: false},
            {data: 'code', name: 'code'},
            {data: 'label', name: 'label'},
            {data: 'label_en', name: 'label_en'},
            {data: 'unit', name: 'unit'},
            {data: 'base_price', name: 'base_price'},
            {data: 'sort_order', name: 'sort_order'},
            {data: 'status', name: 'status', orderable: false, searchable: false},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ];
    </script>
    @include('layouts.admin.inc.ajax', ['url' => 'blood-products'])
@endpush
