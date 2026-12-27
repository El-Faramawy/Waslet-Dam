@extends('layouts.bank.app')

@section('title', 'الأسعار والشروط')
@section('page_title', 'إدارة الأسعار والشروط وقوالب القبول')

@section('content')
    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-tiers" type="button">1) باقات الأسعار والمتبرعين</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-presets" type="button">2) قوالب الشروط المحفوظة</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-prices" type="button">3) فروق أسعار الفصائل النادرة</button></li>
    </ul>

    <div class="tab-content">
        {{-- TAB 1: Pricing Tiers --}}
        <div class="tab-pane fade show active" id="tab-tiers">
            <div class="wd-panel">
                <p class="small text-muted mb-3">هذه الباقات تظهر للمريض عند الحجز المباشر (مثلاً: سعر الكيس مع متبرع vs بدون متبرع).</p>
                @foreach($pricing['products'] as $product)
                    @php $rows = $pricing['tiers']->get($product->id, collect()); @endphp
                    <form class="border rounded-4 p-3 mb-3 js-tiers-form">
                        <input type="hidden" name="blood_product_id" value="{{ $product->id }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-800 mb-0">{{ $product->label }}</h6>
                            <button type="submit" class="btn btn-sm btn-wd">حفظ باقات {{ $product->short_label }}</button>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            @forelse($rows as $i => $tier)
                                <div class="row g-2 align-items-center">
                                    <input type="hidden" name="tiers[{{ $i }}][id]" value="{{ $tier->id }}">
                                    <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="tiers[{{ $i }}][title]" value="{{ $tier->title }}" required></div>
                                    <div class="col-md-2"><input type="number" class="form-control form-control-sm" name="tiers[{{ $i }}][price_per_bag]" value="{{ $tier->price_per_bag }}" min="0" required></div>
                                    <div class="col-md-2"><input type="number" class="form-control form-control-sm" name="tiers[{{ $i }}][donors_per_bag]" value="{{ $tier->donors_per_bag }}" min="0"></div>
                                    <div class="col-md-2">
                                        <select class="form-select form-select-sm" name="tiers[{{ $i }}][donor_scope]">
                                            <option value="none" {{ $tier->donor_scope === 'none' ? 'selected' : '' }}>بدون متبرعين</option>
                                            <option value="any" {{ $tier->donor_scope === 'any' ? 'selected' : '' }}>أي فصيلة</option>
                                            <option value="same" {{ $tier->donor_scope === 'same' ? 'selected' : '' }}>نفس الفصيلة</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="tiers[{{ $i }}][badge]" value="{{ $tier->badge }}" placeholder="شارة"></div>
                                </div>
                            @empty
                                <div class="small text-muted">لا توجد باقات مضافة لهذا المشتق.</div>
                            @endforelse
                        </div>
                    </form>
                @endforeach
            </div>
        </div>

        {{-- TAB 2: Term Presets --}}
        <div class="tab-pane fade" id="tab-presets">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="wd-panel">
                        <h6 class="fw-800 mb-3">إضافة قالب شروط جديد</h6>
                        <form id="presetForm">
                            <div class="mb-3"><label class="form-label">اسم القالب</label><input type="text" name="name" class="form-control" required></div>
                            <div class="mb-3"><label class="form-label">نص الشروط</label><textarea name="text" class="form-control" rows="4" required></textarea></div>
                            <button type="submit" class="btn btn-wd w-100">حفظ القالب</button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="wd-panel">
                        <h6 class="fw-800 mb-3">القوالب المحفوظة ({{ $pricing['presets']->count() }})</h6>
                        @forelse($pricing['presets'] as $preset)
                            <div class="p-3 border rounded-3 mb-2 d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <strong class="d-block">{{ $preset->name }}</strong>
                                    <div class="small text-muted">{{ $preset->text }}</div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger js-del-preset" data-id="{{ $preset->id }}"><i class="bi bi-trash"></i></button>
                            </div>
                        @empty
                            <div class="text-muted small">لا توجد قوالب محفوظة بعد.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: Rare Type Prices (stable base snapshot) --}}
        <div class="tab-pane fade" id="tab-prices">
            <div class="wd-panel">
                <p class="small text-muted mb-3">تجاوز سعر فصيلة معينة لكل مشتق (اتركه 0 لاستخدام سعر الباقة الافتراضي).</p>
                @foreach($pricing['products'] as $product)
                    @php
                        $productPrices = $pricing['type_prices']->where('blood_product_id', $product->id)->keyBy('blood_type');
                        $baseMin = (int) ($pricing['tiers']->get($product->id)?->min('price_per_bag') ?? $product->base_price);
                    @endphp
                    <form class="border rounded-4 p-3 mb-3 js-prices-form" data-base-min="{{ $baseMin }}">
                        <input type="hidden" name="blood_product_id" value="{{ $product->id }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-800 mb-0">{{ $product->label }} <small class="text-muted">(المرجع: {{ $baseMin }} ج)</small></h6>
                            <button type="submit" class="btn btn-sm btn-wd">حفظ الأسعار</button>
                        </div>
                        <div class="row g-2">
                            @foreach($pricing['blood_types'] as $i => $type)
                                @php $val = (int) ($productPrices->get($type)?->price ?? 0); @endphp
                                <div class="col-6 col-md-3">
                                    <label class="form-label small fw-bold d-flex justify-content-between">
                                        <span>{{ $type }}</span>
                                        <span class="js-diff text-muted">{{ $val > 0 ? (($val - $baseMin >= 0 ? '+' : '') . ($val - $baseMin) . ' ج') : '' }}</span>
                                    </label>
                                    <input type="hidden" name="prices[{{ $i }}][blood_type]" value="{{ $type }}">
                                    <input type="number" min="0" class="form-control form-control-sm js-price-input" name="prices[{{ $i }}][price]" value="{{ $val }}">
                                </div>
                            @endforeach
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$('.js-tiers-form').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.pricing.tiers')) }}, $(this).serialize())
        .done(res => wdToast(res.message))
        .fail(() => wdToast('تعذر حفظ الباقات', 'error'));
});

$('#presetForm').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.pricing.presets')) }}, $(this).serialize())
        .done(res => { wdToast(res.message); window.location.reload(); })
        .fail(() => wdToast('تعذر حفظ القالب', 'error'));
});

$(document).on('click', '.js-del-preset', function () {
    const id = $(this).data('id');
    $.ajax({ url: "{{ url('bank/pricing/presets') }}/" + id, method: 'DELETE' })
        .done(res => { wdToast(res.message); window.location.reload(); });
});

// Compute rare-type diff strictly against the frozen form data-base-min snapshot
$(document).on('input', '.js-price-input', function () {
    const baseMin = Number($(this).closest('.js-prices-form').data('base-min') || 0);
    const val = Number($(this).val() || 0);
    const $diff = $(this).closest('.col-6').find('.js-diff');
    $diff.text(val > 0 ? ((val - baseMin >= 0 ? '+' : '') + (val - baseMin) + ' ج') : '');
});

$('.js-prices-form').on('submit', function (event) {
    event.preventDefault();
    $.post({{ Js::from(route('bank.pricing.type-prices')) }}, $(this).serialize())
        .done(res => wdToast(res.message))
        .fail(() => wdToast('تعذر حفظ الأسعار', 'error'));
});
</script>
@endpush
