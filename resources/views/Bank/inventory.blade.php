@extends('layouts.bank.app')

@section('title', 'إدارة الرصيد')
@section('page_title', 'إدارة الرصيد اللحظي')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-stat-card icon="bi-droplet-fill" :value="number_format($overview['blood_total'])" label="إجمالي أكياس الدم" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="bi-moisture" :value="number_format($overview['other_total'])" label="بلازما وكرايو وصفائح" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="bi-exclamation-triangle-fill" :value="$overview['low_count']" label="فصائل منخفضة / نافدة" icon-bg="#FFF4E0" icon-color="#E08A00" /></div>
        <div class="col-6 col-xl-3"><x-stat-card icon="bi-calendar2-check-fill" :value="$overview['pending_bookings']" label="حجوزات معلّقة" icon-bg="#E8F1FB" icon-color="#1976D2" /></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="wd-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="wd-panel-title mb-0"><i class="bi bi-box-seam text-wd ms-1"></i> جدول إدارة الرصيد</h2>
                        <small class="text-muted">يظهر التحديث فوراً للمرضى في نتائج البحث</small>
                    </div>
                    <button type="button" class="btn btn-wd btn-sm px-3" data-bs-toggle="modal" data-bs-target="#batchModal">
                        <i class="bi bi-plus-circle-fill ms-1"></i> إضافة / خصم دفعة
                    </button>
                </div>

                <ul class="nav nav-pills mb-3 gap-1" role="tablist">
                    @foreach($overview['products'] as $index => $product)
                        <li class="nav-item">
                            <button class="nav-link {{ $index === 0 ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#inv-{{ $product->id }}" type="button">
                                {{ $product->short_label }}
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($overview['products'] as $index => $product)
                        <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="inv-{{ $product->id }}">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>الفصيلة</th>
                                            <th>الحالة</th>
                                            <th>الرصيد ({{ $product->unit }})</th>
                                            <th>حفظ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($overview['blood_types'] as $type)
                                            @php $qty = (int) ($overview['matrix'][$product->id][$type] ?? 0); @endphp
                                            <tr class="js-stock-row" data-product="{{ $product->id }}" data-type="{{ $type }}">
                                                <td><span class="badge bg-danger fs-6">{{ $type }}</span></td>
                                                <td>
                                                    <span class="badge js-state {{ $qty === 0 ? 'bg-danger' : ($qty <= 5 ? 'bg-warning text-dark' : 'bg-success') }}">
                                                        {{ $qty === 0 ? 'نافد' : ($qty <= 5 ? 'منخفض' : 'متوفر') }}
                                                    </span>
                                                </td>
                                                <td style="max-width:160px">
                                                    <input type="number" min="0" class="form-control form-control-sm js-qty" value="{{ $qty }}">
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-danger js-save-stock">حفظ</button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="wd-panel">
                <h2 class="wd-panel-title mb-3"><i class="bi bi-activity text-wd ms-1"></i> سجل حركة الرصيد</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0 small">
                    @forelse($overview['logs'] as $log)
                        <li class="p-2 border rounded bg-light">
                            <span class="badge {{ $log->type === 'add' ? 'bg-success' : ($log->type === 'sub' ? 'bg-danger' : 'bg-secondary') }} ms-1">
                                {{ $log->type === 'add' ? '+' : ($log->type === 'sub' ? '−' : 'i') }}
                            </span>
                            {{ $log->message }}
                            <div class="text-muted mt-1">{{ $log->created_at?->diffForHumans() }}</div>
                        </li>
                    @empty
                        <li class="text-muted text-center py-3">لا توجد حركات مسجلة بعد.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="modal fade" id="batchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-800">تحديث الرصيد بدفعة</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal"></button>
                </div>
                <form id="batchForm">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">المشتق</label>
                            <select name="blood_product_id" class="form-select">
                                @foreach($overview['products'] as $product)
                                    <option value="{{ $product->id }}">{{ $product->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">الفصيلة</label>
                                <select name="blood_type" class="form-select">
                                    @foreach($overview['blood_types'] as $type)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">نوع العملية</label>
                                <select name="mode" class="form-select">
                                    <option value="add">إضافة (+)</option>
                                    <option value="sub">خصم (−)</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label">الكمية</label>
                            <input type="number" name="amount" min="1" value="5" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-wd">تطبيق</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).on('click', '.js-save-stock', function () {
    const $row = $(this).closest('.js-stock-row');
    const qty = Number($row.find('.js-qty').val() || 0);
    $.post({{ Js::from(route('bank.inventory.update')) }}, {
        blood_product_id: $row.data('product'),
        blood_type: $row.data('type'),
        quantity: qty
    }).done(function (res) {
        wdToast(res.message);
        const $badge = $row.find('.js-state');
        $badge.removeClass('bg-danger bg-warning bg-success text-dark');
        if (qty === 0) $badge.addClass('bg-danger').text('نافد');
        else if (qty <= 5) $badge.addClass('bg-warning text-dark').text('منخفض');
        else $badge.addClass('bg-success').text('متوفر');
    }).fail(function (xhr) { wdToast(wdFirstError(xhr, 'تعذر تحديث الرصيد'), 'error'); });
});

$('#batchForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.inventory.batch')) }}, $(this).serialize())
        .done(function (res) {
            wdToast(res.message);
            window.location.reload();
        })
        .fail(function (xhr) { wdToast(wdFirstError(xhr, 'تعذر تنفيذ الدفعة'), 'error'); });
});
</script>
@endpush
