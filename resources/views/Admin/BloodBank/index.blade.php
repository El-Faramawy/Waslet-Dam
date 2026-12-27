@extends('layouts.admin.app')
@section('page_title')
    بنوك الدم
@endsection
@section('content')
    <x-list.card>
        <x-list.card-header name="بنوك الدم" :add_button="true" :delete_button="true"></x-list.card-header>
        <x-list.card-body :responsive="true">
            <th class="text-white"><input type="checkbox" id="master"></th>
            <th class="text-white">الكود</th>
            <th class="text-white">اسم البنك</th>
            <th class="text-white">المحافظة</th>
            <th class="text-white">إجمالي الرصيد</th>
            <th class="text-white">نطاق التغطية</th>
            <th class="text-white">التوثيق</th>
            <th class="text-white">الحالة</th>
            <th class="text-white">تحكم</th>
        </x-list.card-body>
    </x-list.card>

    <x-list.modal name="بيانات بنك الدم" :save_button="true" size="modal-lg"></x-list.modal>
@endsection
@push('admin_js')
    @include('Admin.BloodBank.parts.scripts')
    @include('layouts.admin.inc.ajax', ['url' => 'blood-banks'])
@endpush
