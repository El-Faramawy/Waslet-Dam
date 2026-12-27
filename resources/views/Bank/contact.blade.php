@extends('layouts.bank.app')

@section('title', 'الدعم والتواصل')
@section('page_title', 'تواصل مع إدارة المنصة')

@section('content')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="wd-panel">
                <h2 class="wd-panel-title mb-3">إرسال تذكرة دعم</h2>
                <form id="ticketForm">
                    <div class="mb-3"><label class="form-label">الموضوع</label><input type="text" name="subject" class="form-control" required></div>
                    <div class="mb-3">
                        <label class="form-label">الأولوية</label>
                        <select name="priority" class="form-select">
                            <option value="normal">عادية</option>
                            <option value="urgent">عاجلة</option>
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">تفاصيل الرسالة</label><textarea name="message" class="form-control" rows="4" required></textarea></div>
                    <button type="submit" class="btn btn-wd w-100">إرسال التذكرة</button>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="wd-panel">
                <h2 class="wd-panel-title mb-3">سجل تذاكر الدعم ({{ $tickets->count() }})</h2>
                @forelse($tickets as $ticket)
                    <div class="p-3 border rounded-3 mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="font-monospace">{{ $ticket->code }}</strong>
                            <div>
                                <span class="badge {{ $ticket->priority === 'urgent' ? 'bg-danger' : 'bg-secondary' }}">{{ $ticket->priority === 'urgent' ? 'عاجلة' : 'عادية' }}</span>
                                <span class="badge {{ $ticket->is_read ? 'bg-success' : 'bg-warning text-dark' }}">{{ $ticket->is_read ? 'تمت المراجعة' : 'جديدة' }}</span>
                            </div>
                        </div>
                        <div class="fw-bold small">{{ $ticket->subject }}</div>
                        <div class="small text-muted">{{ $ticket->message }}</div>
                        @if($ticket->notes)
                            <div class="mt-2 p-2 rounded bg-light small"><strong>رد الإدارة:</strong> {{ $ticket->notes }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted small text-center py-4">لا توجد تذاكر دعم مرسلة بعد.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$('#ticketForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.contact.store')) }}, $(this).serialize())
        .done(res => { wdToast(res.message); window.location.reload(); })
        .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر إرسال التذكرة'), 'error'));
});
</script>
@endpush
