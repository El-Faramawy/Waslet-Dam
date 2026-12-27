@extends('layouts.admin.app')
@section('page_title') رسائل وتذاكر التواصل @endsection

@section('content')
    <x-list.card>
        <x-list.card-header name="رسائل وتذاكر التواصل" :add_button="false" :delete_button="true"></x-list.card-header>
        <x-list.card-body :responsive="true">
            <th class="text-white"><input type="checkbox" id="master"></th>
            <th class="text-white">الكود</th>
            <th class="text-white">المصدر</th>
            <th class="text-white">الأولوية</th>
            <th class="text-white">الاسم</th>
            <th class="text-white">رقم الهاتف / واتساب</th>
            <th class="text-white">المحافظة</th>
            <th class="text-white">الموضوع</th>
            <th class="text-white">حالة القراءة</th>
            <th class="text-white">تاريخ الإرسال</th>
            <th class="text-white">تحكم</th>
        </x-list.card-body>
    </x-list.card>

    <x-list.modal name="تفاصيل الرسالة" :save_button="true" size="modal-lg"></x-list.modal>
@endsection

@push('admin_js')
    @include('Admin.ContactMessage.parts.scripts')
    @include('layouts.admin.inc.ajax', ['url' => 'contact-messages'])
@endpush
