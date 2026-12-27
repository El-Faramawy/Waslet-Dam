@extends('layouts.bank.app')

@section('title', 'الإشعارات')
@section('page_title', 'مركز الإشعارات')

@section('content')
    <div class="wd-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="btn-group">
                <a href="{{ route('bank.notifications', ['filter' => 'all']) }}" class="btn btn-sm {{ $filter === 'all' ? 'btn-danger' : 'btn-outline-secondary' }}">الكل</a>
                <a href="{{ route('bank.notifications', ['filter' => 'unread']) }}" class="btn btn-sm {{ $filter === 'unread' ? 'btn-danger' : 'btn-outline-secondary' }}">غير مقروءة ({{ $unreadCount }})</a>
                <a href="{{ route('bank.notifications', ['filter' => 'read']) }}" class="btn btn-sm {{ $filter === 'read' ? 'btn-danger' : 'btn-outline-secondary' }}">مقروءة</a>
            </div>
            @if($unreadCount > 0)
                <button type="button" class="btn btn-sm btn-outline-success" id="markAllBtn">
                    <i class="bi bi-check2-all ms-1"></i> تحديد الكل كمقروء
                </button>
            @endif
        </div>

        <div class="d-flex flex-column gap-2">
            @forelse($notifications as $notification)
                <div class="p-3 border rounded-3 d-flex justify-content-between align-items-start gap-2 {{ $notification->read_at === null ? 'bg-danger-subtle border-danger' : 'bg-white' }}">
                    <div>
                        <strong class="d-block">{{ $notification->title }}</strong>
                        <div class="small text-muted">{{ $notification->message }}</div>
                        <small class="text-secondary">{{ $notification->created_at?->diffForHumans() }}</small>
                    </div>
                    @if($notification->read_at === null)
                        <button type="button" class="btn btn-sm btn-light border js-mark-read" data-id="{{ $notification->id }}">تحديد كمقروء</button>
                    @else
                        <span class="badge bg-success-subtle text-success">مقروء</span>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted py-4">لا توجد إشعارات حالياً.</div>
            @endforelse
        </div>

        <div class="mt-3">{{ $notifications->withQueryString()->links() }}</div>
    </div>
@endsection

@push('scripts')
<script>
$(document).on('click', '.js-mark-read', function () {
    const id = $(this).data('id');
    $.post("{{ url('bank/notifications') }}/" + id + "/read")
        .done(() => window.location.reload());
});
$('#markAllBtn').on('click', function () {
    $.post({{ Js::from(route('bank.notifications.read-all')) }})
        .done(res => { wdToast(res.message); window.location.reload(); });
});
</script>
@endpush
