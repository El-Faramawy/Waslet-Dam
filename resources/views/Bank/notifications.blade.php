@extends('layouts.bank.app')

@section('title', 'جميع الإشعارات')
@section('page_title', 'جميع الإشعارات')
@section('page_icon', 'bi-bell-fill')

@section('content')
    <div class="wd-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="wd-panel-title"><i class="bi bi-bell-fill text-wd ms-1"></i> مركز جميع الإشعارات</h2>
                <small class="text-muted">إجمالي غير المقروء: <b class="text-wd">{{ $unreadCount }}</b> إشعار</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="wd-filter-pills" role="group" aria-label="تصفية الإشعارات">
                    <a href="{{ route('bank.notifications', ['filter' => 'all']) }}" class="btn {{ $filter === 'all' ? 'active' : '' }}">الكل</a>
                    <a href="{{ route('bank.notifications', ['filter' => 'unread']) }}" class="btn {{ $filter === 'unread' ? 'active' : '' }}">غير مقروءة ({{ $unreadCount }})</a>
                    <a href="{{ route('bank.notifications', ['filter' => 'read']) }}" class="btn {{ $filter === 'read' ? 'active' : '' }}">مقروءة</a>
                </div>
                @if($unreadCount > 0)
                    <button type="button" class="btn btn-sm btn-wd" id="markAllBtn">
                        <i class="bi bi-check2-all ms-1"></i> تحديد الكل كمقروء
                    </button>
                @endif
            </div>
        </div>

        <div class="d-flex flex-column gap-2">
            @forelse($notifItems as $item)
                <div class="wd-notif-page-item {{ $item['is_unread'] ? 'unread' : '' }}">
                    <span class="wd-notif-page-ic {{ $item['ic_class'] }}"><i class="bi {{ $item['icon'] }}"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <strong class="text-dark">{{ $item['title'] }}</strong>
                            <small class="text-muted">{{ $item['time_ago'] }}</small>
                        </div>
                        <div class="small text-muted mt-1">{{ $item['message'] }}</div>
                    </div>
                    <div class="flex-shrink-0">
                        @if($item['is_unread'])
                            <button type="button" class="btn btn-sm btn-wd-light js-mark-read" data-id="{{ $item['id'] }}">تحديد كمقروء</button>
                        @else
                            <span class="badge bg-success-subtle text-success px-2 py-1"><i class="bi bi-check2 ms-1"></i> مقروء</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-5">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2 opacity-50"></i>
                    لا توجد إشعارات في هذا التصنيف حالياً.
                </div>
            @endforelse
        </div>

        <div class="mt-3">{{ $notifications->withQueryString()->links() }}</div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.notifications-js')
@endpush
