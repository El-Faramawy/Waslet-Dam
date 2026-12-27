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

                        @if($item['detail'] !== null)
                            <div class="wd-notif-meta-strip">
                                <span class="badge {{ $item['detail']['status_class'] }}">{{ $item['detail']['status_label'] }}</span>
                                <span class="font-monospace fw-bold text-wd">#{{ $item['detail']['code'] }}</span>
                                <span class="text-dark fw-semibold"><i class="bi bi-person ms-1 text-muted"></i>{{ $item['detail']['patient_name'] }}</span>
                                <span class="text-muted"><i class="bi bi-droplet-fill ms-1 text-wd"></i>{{ $item['detail']['items_text'] }}</span>
                                @if($item['detail']['total_amount'] > 0)
                                    <span class="fw-800 text-success ms-auto">{{ number_format($item['detail']['total_amount']) }} ج.م</span>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="flex-shrink-0 d-flex flex-wrap align-items-center gap-2">
                        @if($item['detail'] !== null)
                            <button type="button" class="btn btn-sm btn-wd-outline js-open-notif-detail" data-id="{{ $item['id'] }}">
                                <i class="bi bi-eye-fill ms-1"></i> عرض التفاصيل
                            </button>
                        @endif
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

    <div class="modal fade" id="notifDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="wd-modal-head d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="modal-title fw-800 mb-1" id="ndTitle">تفاصيل الطلب</h5>
                        <div class="small opacity-75" id="ndSub"></div>
                    </div>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <div class="modal-body p-4" id="ndBody"></div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0 d-flex flex-wrap justify-content-between gap-2">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إغلاق</button>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-wd-light d-none" id="ndMarkReadBtn">
                            <i class="bi bi-check2 ms-1"></i> تحديد كمقروء
                        </button>
                        <a href="#" class="btn btn-wd px-4" id="ndManageLink">
                            <i class="bi bi-box-arrow-up-left ms-1"></i> <span>إدارة الطلب</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.notifications-js')
@endpush
