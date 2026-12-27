@extends('layouts.bank.app')

@section('title', 'الحجوزات')
@section('page_title', 'إدارة الحجوزات الحالية والتقييمات السرية')

@section('content')
    <form method="GET" action="{{ route('bank.bookings') }}" class="wd-panel mb-3 no-print">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold">الحالة</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">الكل</option>
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>قيد الانتظار</option>
                    <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>مقبول</option>
                    <option value="done" {{ $status === 'done' ? 'selected' : '' }}>مكتمل</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>ملغي</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold">المصدر</label>
                <select name="source" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">الكل</option>
                    <option value="direct" {{ $source === 'direct' ? 'selected' : '' }}>حجز مباشر</option>
                    <option value="request" {{ $source === 'request' ? 'selected' : '' }}>طلب موحّد</option>
                </select>
            </div>
        </div>
    </form>

    <div class="wd-panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>الكود</th>
                        <th>المريض</th>
                        <th>البنود</th>
                        <th>المبلغ</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td class="font-monospace fw-bold">{{ $booking->code }}<div class="small text-muted">{{ $booking->source === 'request' ? 'طلب موحّد' : 'مباشر' }}</div></td>
                            <td>
                                <div class="fw-bold">{{ $booking->patient_name }}</div>
                                <div class="small text-muted font-monospace" dir="ltr">{{ $booking->phone }}</div>
                            </td>
                            <td class="small">{{ $booking->items->map(fn ($item) => $item->bags . '×' . ($item->bloodProduct?->short_label ?? '') . ' ' . $item->blood_type)->implode('، ') }}</td>
                            <td>{{ number_format($booking->total_amount) }} ج</td>
                            <td><x-status-badge :status="$booking->status" /></td>
                            <td>
                                @if($booking->status === 'pending')
                                    <button class="btn btn-sm btn-info text-white js-status" data-id="{{ $booking->id }}" data-status="accepted">قبول</button>
                                    <button class="btn btn-sm btn-outline-danger js-status" data-id="{{ $booking->id }}" data-status="cancelled">إلغاء</button>
                                @elseif($booking->status === 'accepted')
                                    <button class="btn btn-sm btn-success js-status" data-id="{{ $booking->id }}" data-status="done">تأكيد التسليم</button>
                                    <button class="btn btn-sm btn-outline-danger js-status" data-id="{{ $booking->id }}" data-status="cancelled">إلغاء</button>
                                @elseif($booking->status === 'done' && $booking->completed_at)
                                    @php
                                        $unlockAt = $booking->completed_at->copy()->addHours(24);
                                        $myRating = $booking->ratings->firstWhere('rater_type', 'bank');
                                        $peerRating = $booking->ratings->firstWhere('rater_type', 'patient');
                                    @endphp
                                    @if(now()->lt($unlockAt) && $myRating === null)
                                        <button class="btn btn-sm btn-warning js-open-rate" data-id="{{ $booking->id }}" data-code="{{ $booking->code }}">قيّم العميل</button>
                                    @elseif(now()->lt($unlockAt))
                                        <span class="small text-muted">محجوب (24 س)</span>
                                    @elseif($peerRating)
                                        <span class="small text-success fw-bold">تقييم العميل: {{ $peerRating->score }}/5 ★</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">لا توجد حجوزات.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $bookings->links() }}</div>
    </div>

    <x-rating-modal
        id="ratePatientModal"
        form-id="rateForm"
        title="تقييم العميل"
        booking-input-id="rateBookingId"
        code-span-id="rateCode"
        submit-text="حفظ التقييم"
    />
@endsection

@push('scripts')
<script>
$(document).on('click', '.js-status', function () {
    const id = $(this).data('id');
    const status = $(this).data('status');
    $.post("{{ url('bank/bookings') }}/" + id + "/status", { status: status })
        .done(res => { wdToast(res.message); window.location.reload(); })
        .fail(() => wdToast('تعذر تحديث الحالة', 'error'));
});
$(document).on('click', '.js-open-rate', function () {
    $('#rateBookingId').val($(this).data('id'));
    $('#rateCode').text('#' + $(this).data('code'));
    bootstrap.Modal.getOrCreateInstance(document.getElementById('ratePatientModal')).show();
});
$('#rateForm').on('submit', function (event) {
    event.preventDefault();
    $.post("{{ url('bank/bookings') }}/" + $('#rateBookingId').val() + "/rate", $(this).serialize())
        .done(res => { wdToast(res.message); window.location.reload(); })
        .fail(xhr => wdToast((xhr.responseJSON?.errors && xhr.responseJSON.errors[0]) || 'تعذر حفظ التقييم', 'error'));
});
</script>
@endpush
