@extends('layouts.bank.app')

@section('title', 'الطلبات الجديدة')
@section('page_title', 'الطلبات الموحّدة المطابقة لنطاقك ورصيدك')

@section('content')
    <div class="row g-3">
        @forelse($entries as $entry)
            @php
                $req = $entry['request'];
                $offer = $entry['my_offer'];
            @endphp
            <div class="col-md-6">
                <div class="wd-panel h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="fw-900 mb-0 font-monospace">#{{ $req->code }}</h6>
                            <small class="text-muted">{{ $req->patient_name }} · <span dir="ltr">{{ $entry['masked_phone'] }}</span></small>
                        </div>
                        <span class="badge {{ $req->urgency === 'urgent' ? 'bg-danger' : 'bg-secondary' }}">
                            {{ $req->urgency === 'urgent' ? 'عاجل' : 'عادي' }}
                        </span>
                    </div>

                    <div class="d-flex flex-wrap gap-1 mb-2">
                        @foreach($req->items as $item)
                            <span class="badge bg-danger-subtle text-danger">{{ $item->bags }} × {{ $item->bloodProduct?->short_label }} ({{ $item->blood_type }})</span>
                        @endforeach
                    </div>

                    <div class="small text-muted mb-3">
                        <i class="bi bi-geo-alt ms-1"></i> {{ $req->city?->name ?? 'موقع GPS' }}
                        @if($req->hospital) · {{ $req->hospital }} @endif
                    </div>

                    <div class="mt-auto d-flex flex-wrap gap-2">
                        @if($offer === null || $offer->status === 'withdrawn')
                            <button type="button" class="btn btn-sm btn-wd js-open-offer" data-id="{{ $req->id }}" data-code="{{ $req->code }}">إرسال عرض قبول</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary js-decline" data-id="{{ $req->id }}">اعتذار</button>
                        @elseif($offer->status === 'offered')
                            <span class="badge bg-primary align-self-center">عرض مرسل ({{ $offer->eta_minutes }} د)</span>
                            <button type="button" class="btn btn-sm btn-outline-danger ms-auto js-withdraw" data-id="{{ $req->id }}">سحب العرض</button>
                        @else
                            <x-status-badge :status="$offer->status" />
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="wd-panel text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    لا توجد طلبات جديدة مطابقة لنطاقك ورصيدك حالياً.
                </div>
            </div>
        @endforelse
    </div>

    <div class="modal fade" id="offerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-800">إرسال عرض قبول <span id="offerCode" class="font-monospace text-wd"></span></h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal"></button>
                </div>
                <form id="offerForm">
                    <input type="hidden" id="offerRequestId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">زمن التجهيز المتوقع (بالدقائق)</label>
                            <input type="number" name="eta_minutes" min="5" max="720" value="30" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">شروط وملاحظات البنك للمريض</label>
                            <textarea name="note" rows="3" class="form-control" placeholder="مثال: إحضار جواب المستشفى وصورة البطاقة..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-wd">إرسال العرض</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).on('click', '.js-open-offer', function () {
    $('#offerRequestId').val($(this).data('id'));
    $('#offerCode').text('#' + $(this).data('code'));
    bootstrap.Modal.getOrCreateInstance(document.getElementById('offerModal')).show();
});
$('#offerForm').on('submit', function (event) {
    event.preventDefault();
    const id = $('#offerRequestId').val();
    $.post("{{ url('bank/requests') }}/" + id + "/offer", $(this).serialize())
        .done(res => { wdToast(res.message); window.location.reload(); })
        .fail(xhr => wdToast(wdFirstError(xhr, 'تعذر إرسال العرض'), 'error'));
});
$(document).on('click', '.js-decline', function () {
    $.post("{{ url('bank/requests') }}/" + $(this).data('id') + "/decline")
        .done(res => { wdToast(res.message); window.location.reload(); });
});
$(document).on('click', '.js-withdraw', function () {
    $.post("{{ url('bank/requests') }}/" + $(this).data('id') + "/withdraw")
        .done(res => { wdToast(res.message); window.location.reload(); });
});
</script>
@endpush
