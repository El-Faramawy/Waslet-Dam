@extends('layouts.admin.app')
@section('page_title')
    الأمراض المزمنة
@endsection
@section('content')
    <x-list.card>
        <x-list.card-header name="الأمراض المزمنة" :add_button="true" :delete_button="true"></x-list.card-header>
        <x-list.card-body :responsive="true">
            <th class="text-white"><input type="checkbox" id="master"></th>
            <th class="text-white">الكود</th>
            <th class="text-white">الاسم</th>
            <th class="text-white">الترتيب</th>
            <th class="text-white">الحالة</th>
            <th class="text-white">تحكم</th>
        </x-list.card-body>
    </x-list.card>

    <x-list.modal name="الأمراض المزمنة" :save_button="true"></x-list.modal>
@endsection
@push('admin_js')
    <script>
        var columns = [
            {data: 'checkbox', name: 'checkbox', orderable: false, searchable: false},
            {data: 'code', name: 'code'},
            {data: 'label', name: 'label'},
            {data: 'sort_order', name: 'sort_order'},
            {data: 'status', name: 'status', orderable: false, searchable: false},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ];
    </script>
    @include('layouts.admin.inc.ajax', ['url' => 'chronic-conditions'])
@endpush
