@extends('layouts.bank.app')

@section('title', 'إدارة الرصيد')
@section('page_title', 'إدارة الرصيد اللحظي')
@section('page_icon', 'bi-box-seam-fill')

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic"><i class="bi bi-droplet-fill"></i></div><div><div class="v">{{ number_format($overview['blood_total']) }}</div><div class="l">إجمالي أكياس الدم</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic"><i class="bi bi-moisture"></i></div><div><div class="v">{{ number_format($overview['other_total']) }}</div><div class="l">بلازما وكرايو وصفائح</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#FFF4E0;color:#E08A00"><i class="bi bi-exclamation-triangle-fill"></i></div><div><div class="v">{{ $overview['low_count'] }}</div><div class="l">فصائل منخفضة / نافدة</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="wd-stat"><div class="ic" style="background:#E8F1FB;color:#1976D2"><i class="bi bi-calendar2-check-fill"></i></div><div><div class="v">{{ $overview['pending_bookings'] }}</div><div class="l">حجوزات معلّقة</div></div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="wd-panel">
                <div class="mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="wd-panel-title"><i class="bi bi-box-seam text-wd ms-1"></i> جدول إدارة الرصيد اللحظي</h2>
                            <small class="text-muted">حدّث عدد الأكياس بالأزرار (+) و(−) أو بالكتابة المباشرة — يظهر التغيير فوراً للمرضى</small>
                        </div>
                        <button type="button" class="btn btn-wd btn-sm px-3 py-2 no-print" data-bs-toggle="modal" data-bs-target="#batchModal">
                            <i class="bi bi-plus-circle-fill ms-1"></i> إضافة دفعة أكياس
                        </button>
                    </div>

                    <div class="nav wd-kind-pills" role="tablist">
                        @foreach($overview['product_tabs'] as $index => $tab)
                            <button type="button"
                                    role="tab"
                                    aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                                    class="btn js-inv-tab {{ $index === 0 ? 'active' : '' }}"
                                    data-bs-toggle="pill"
                                    data-bs-target="#inv-{{ $tab['product']->id }}">
                                <i class="bi {{ $tab['product']->icon }} ms-1"></i>
                                {{ $tab['product']->short_label }}
                                <span class="badge bg-light text-dark ms-1">{{ $tab['total'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="tab-content">
                    @foreach($overview['product_tabs'] as $index => $tab)
                        <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="inv-{{ $tab['product']->id }}">
                            <div class="table-responsive">
                                <table class="table table-wd table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>الفصيلة</th>
                                            <th>حالة التوفر</th>
                                            <th>عدد الأكياس ({{ $tab['product']->unit }})</th>
                                            <th>نطاق أسعار الخيارات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($tab['rows'] as $row)
                                            <tr class="js-stock-row"
                                                data-product="{{ $tab['product']->id }}"
                                                data-type="{{ $row['type'] }}"
                                                data-unit="{{ $tab['product']->unit }}">
                                                <td><span class="badge bg-danger fs-6 px-3 py-2 ltr">{{ $row['type'] }}</span></td>
                                                <td style="min-width:155px">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <span class="badge js-state {{ $row['lvl_cls'] }}">{{ $row['lvl_label'] }}</span>
                                                        <small class="text-muted fw-bold js-qty-label">{{ $row['qty'] }} {{ $tab['product']->unit }}</small>
                                                    </div>
                                                    <div class="wd-level"><span class="js-level-bar {{ $row['lvl_bar'] }}" style="width:{{ $row['pct'] }}%"></span></div>
                                                </td>
                                                <td style="min-width:210px">
                                                    <div class="d-flex align-items-center gap-1">
                                                        <button type="button" class="btn btn-sm btn-light border js-step" data-delta="-1" title="نقص 1">−</button>
                                                        <input type="number" min="0" class="form-control form-control-sm text-center fw-bold js-qty" value="{{ $row['qty'] }}" style="width:76px">
                                                        <button type="button" class="btn btn-sm btn-light border js-step" data-delta="1" title="زيادة 1">+</button>
                                                        <button type="button" class="btn btn-sm btn-wd-outline js-save-stock me-1">حفظ</button>
                                                    </div>
                                                </td>
                                                <td class="fw-bold text-wd small">
                                                    <div>{{ $row['price_display'] }}</div>
                                                    @if($row['has_custom_price'])
                                                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold" style="font-size:.68rem">{{ $row['diff_label'] }}</span>
                                                    @endif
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
                <h2 class="wd-panel-title mb-3"><i class="bi bi-activity text-wd ms-1"></i> سجل حركة الرصيد والعمليات</h2>
                <ul class="wd-activity mb-0">
                    @forelse($overview['logs'] as $log)
                        <li class="d-flex align-items-start gap-2">
                            <span class="badge {{ $log->type === 'add' ? 'bg-success' : ($log->type === 'sub' ? 'bg-danger' : 'bg-secondary') }} mt-1">
                                {{ $log->type === 'add' ? '+' : ($log->type === 'sub' ? '−' : 'i') }}
                            </span>
                            <div class="flex-grow-1 small">
                                <div class="fw-semibold text-dark">{{ $log->message }}</div>
                                <small class="text-muted">{{ $log->created_at?->diffForHumans() }}</small>
                            </div>
                        </li>
                    @empty
                        <li class="text-muted text-center py-4 small">لا توجد حركات مسجلة بعد.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="modal fade" id="batchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="wd-modal-head d-flex justify-content-between align-items-center">
                    <h5 class="modal-title fw-800 m-0"><i class="bi bi-plus-circle-fill ms-1"></i> تحديث الرصيد بدفعة</h5>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>
                <form id="batchForm">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="wd-segment">
                                    <input type="radio" class="btn-check" name="mode" id="bAdd" value="add" checked>
                                    <label class="btn py-2" for="bAdd"><i class="bi bi-plus-lg"></i> إضافة وارد</label>
                                    <input type="radio" class="btn-check" name="mode" id="bSub" value="sub">
                                    <label class="btn py-2" for="bSub"><i class="bi bi-dash-lg"></i> صرف / تالف</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label">النوع / المشتق</label>
                                <select name="blood_product_id" class="form-select">
                                    @foreach($overview['products'] as $product)
                                        <option value="{{ $product->id }}">{{ $product->label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">الفصيلة</label>
                                <select name="blood_type" class="form-select">
                                    @foreach($overview['blood_types'] as $type)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">عدد الأكياس / الوحدات</label>
                                <input type="number" name="amount" min="1" max="500" value="5" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-wd px-4">تطبيق الدفعة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.inventory-js')
@endpush
