@extends('layouts.admin.app')
@section('page_title')
    مراقبة التقييمات
@endsection
@section('content')
    <x-list.card>
        <x-list.card-header name="مراقبة التقييمات المتبادلة" :add_button="false" :delete_button="false"></x-list.card-header>
        <x-list.card-body :responsive="true">
            <th class="text-white">كود الحجز</th>
            <th class="text-white">بنك الدم</th>
            <th class="text-white">اتجاه التقييم</th>
            <th class="text-white">التقييم</th>
            <th class="text-white">التعليق</th>
            <th class="text-white">حالة الكشف</th>
            <th class="text-white">التاريخ</th>
        </x-list.card-body>
    </x-list.card>
@endsection
@push('admin_js')
    <script>
        var columns = [
            {data: 'booking_code', name: 'booking_code', orderable: false, searchable: false},
            {data: 'bank_name', name: 'bank_name', orderable: false, searchable: false},
            {data: 'rater_label', name: 'rater_label', orderable: false, searchable: false},
            {data: 'stars', name: 'stars', orderable: false, searchable: false},
            {data: 'comment_view', name: 'comment_view', orderable: false, searchable: false},
            {data: 'visibility', name: 'visibility', orderable: false, searchable: false},
            {data: 'created_formatted', name: 'created_at'},
        ];
    </script>
    @include('layouts.admin.inc.ajax', ['url' => 'booking-ratings'])
@endpush
