@extends('layouts.bank.app')

@section('title', 'الأسعار وشروط المتبرعين')
@section('page_title', 'الأسعار وشروط المتبرعين')
@section('page_icon', 'bi-tags-fill')

@section('content')
    <ul class="nav wd-subtabs mb-4" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#sub-tiers" type="button" role="tab">
                <i class="bi bi-sliders"></i> خيارات الشراء والمتبرعين (لكل مشتق)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#sub-rules" type="button" role="tab">
                <i class="bi bi-shield-check"></i> شروط الفصائل والقوالب
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#sub-prices" type="button" role="tab">
                <i class="bi bi-grid-3x3-gap-fill"></i> أسعار الفصائل لكل خيار
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="sub-tiers" role="tabpanel">
            <div class="wd-panel">
                <div class="mb-3">
                    <h2 class="wd-panel-title"><i class="bi bi-sliders text-wd ms-1"></i> خيارات الشراء والمتبرعين لكل مشتق</h2>
                    <small class="text-muted">اختر المشتق وحدد أسعاره وشروط المتبرعين الخاصة به — تظهر مستقلة للمريض في الحجز المباشر والطلبات المختلطة</small>
                </div>

                <div class="nav wd-kind-pills mb-4" role="tablist">
                    @foreach($pricing['products_data'] as $idx => $entry)
                        <button type="button" role="tab" aria-selected="{{ $idx === 0 ? 'true' : 'false' }}" class="btn {{ $idx === 0 ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tiers-p-{{ $entry['product']->id }}">
                            <i class="bi {{ $entry['product']->icon }} ms-1"></i> {{ $entry['product']->short_label }}
                        </button>
                    @endforeach
                </div>

                <div class="tab-content">
                    @foreach($pricing['products_data'] as $idx => $entry)
                        <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}" id="tiers-p-{{ $entry['product']->id }}">
                            <form class="js-tiers-form">
                                <input type="hidden" name="blood_product_id" value="{{ $entry['product']->id }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <h6 class="fw-800 mb-0 text-wd">{{ $entry['product']->label }}</h6>
                                    <button type="button" class="btn btn-sm btn-wd-light js-add-tier">
                                        <i class="bi bi-plus-lg ms-1"></i> إضافة خيار لهذا المشتق
                                    </button>
                                </div>

                                <div class="d-flex flex-column gap-2 mb-3 js-tier-rows">
                                    @forelse($entry['tiers'] as $tierIdx => $tier)
                                        <div class="row g-2 align-items-center p-2 border rounded-3 bg-light js-tier-row">
                                            <input type="hidden" name="tiers[{{ $tierIdx }}][id]" value="{{ $tier->id }}">
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">عنوان الخيار</label>
                                                <input type="text" class="form-control form-control-sm" name="tiers[{{ $tierIdx }}][title]" value="{{ $tier->title }}" required>
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small mb-1">السعر / وحدة (ج)</label>
                                                <input type="number" class="form-control form-control-sm" name="tiers[{{ $tierIdx }}][price_per_bag]" value="{{ $tier->price_per_bag }}" min="0" required>
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small mb-1">متبرعون / وحدة</label>
                                                <input type="number" class="form-control form-control-sm" name="tiers[{{ $tierIdx }}][donors_per_bag]" value="{{ $tier->donors_per_bag }}" min="0">
                                            </div>
                                            <div class="col-6 col-md-2">
                                                <label class="form-label small mb-1">نوع المتبرع</label>
                                                <select class="form-select form-select-sm" name="tiers[{{ $tierIdx }}][donor_scope]">
                                                    <option value="none" {{ $tier->donor_scope === 'none' ? 'selected' : '' }}>بدون متبرعين</option>
                                                    <option value="any" {{ $tier->donor_scope === 'any' ? 'selected' : '' }}>أي فصيلة</option>
                                                    <option value="same" {{ $tier->donor_scope === 'same' ? 'selected' : '' }}>نفس الفصيلة</option>
                                                </select>
                                            </div>
                                            <div class="col-4 col-md-2">
                                                <label class="form-label small mb-1">شارة (اختياري)</label>
                                                <input type="text" class="form-control form-control-sm" name="tiers[{{ $tierIdx }}][badge]" value="{{ $tier->badge }}" placeholder="مثال: الأكثر طلباً">
                                            </div>
                                            <div class="col-2 col-md-1 text-end pt-3">
                                                <button type="button" class="btn btn-sm btn-outline-danger js-remove-tier" title="حذف"><i class="bi bi-trash"></i></button>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="small text-muted p-3 border rounded-3 text-center js-tier-empty">لا توجد باقات مضافة لهذا المشتق — اضغط «+ إضافة خيار لهذا المشتق».</div>
                                    @endforelse
                                </div>

                                <button type="submit" class="btn btn-wd px-5">
                                    <i class="bi bi-check2-circle ms-1"></i> حفظ خيارات {{ $entry['product']->short_label }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="sub-rules" role="tabpanel">
            <div class="row g-4">
                <div class="col-12">
                    <div class="wd-panel">
                        <div class="mb-3">
                            <h2 class="wd-panel-title"><i class="bi bi-shield-check text-wd ms-1"></i> شروط وخيارات كل فصيلة على حدة</h2>
                            <small class="text-muted">اختر لكل فصيلة الشروط المحفوظة مسبقاً وخيارات الشراء المسموحة، أو اكتب شرطاً خاصاً بها</small>
                        </div>

                        <div class="nav wd-kind-pills mb-3" role="tablist">
                            @foreach($pricing['products_data'] as $idx => $entry)
                                <button type="button" role="tab" aria-selected="{{ $idx === 0 ? 'true' : 'false' }}" class="btn {{ $idx === 0 ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#rules-p-{{ $entry['product']->id }}">
                                    <i class="bi {{ $entry['product']->icon }} ms-1"></i> {{ $entry['product']->short_label }}
                                </button>
                            @endforeach
                        </div>

                        <div class="tab-content">
                            @foreach($pricing['products_data'] as $idx => $entry)
                                <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}" id="rules-p-{{ $entry['product']->id }}">
                                    <form class="js-rules-form">
                                        <input type="hidden" name="blood_product_id" value="{{ $entry['product']->id }}">
                                        <div class="table-responsive mb-3">
                                            <table class="table table-wd align-middle mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>الفصيلة</th>
                                                        <th style="min-width:240px">خيارات الشراء المسموحة</th>
                                                        <th style="min-width:200px">قالب الشروط المحفوظ</th>
                                                        <th style="min-width:220px">شرط خاص إضافي (اختياري)</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($entry['type_rows'] as $ti => $row)
                                                        <tr>
                                                            <td>
                                                                <span class="badge bg-danger fs-6 ltr">{{ $row['type'] }}</span>
                                                                <input type="hidden" name="rules[{{ $ti }}][blood_type]" value="{{ $row['type'] }}">
                                                            </td>
                                                            <td>
                                                                @if($entry['tiers']->isNotEmpty())
                                                                    <div class="d-flex flex-wrap gap-2">
                                                                        @foreach($entry['tiers'] as $tier)
                                                                            <label class="small d-inline-flex align-items-center gap-1 border rounded px-2 py-1 bg-light">
                                                                                <input type="checkbox" name="rules[{{ $ti }}][allowed_tier_ids][]" value="{{ $tier->id }}"
                                                                                       {{ empty($row['allowed_ids']) || in_array($tier->id, $row['allowed_ids'], true) ? 'checked' : '' }}>
                                                                                <span>{{ $tier->title }}</span>
                                                                            </label>
                                                                        @endforeach
                                                                    </div>
                                                                @else
                                                                    <span class="small text-muted">أضف باقات في التبويب الأول</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <select name="rules[{{ $ti }}][term_preset_id]" class="form-select form-select-sm">
                                                                    <option value="">الشروط العامة للبنك</option>
                                                                    @foreach($pricing['presets'] as $preset)
                                                                        <option value="{{ $preset->id }}" {{ (int) ($row['rule']?->term_preset_id ?? 0) === $preset->id ? 'selected' : '' }}>
                                                                            {{ $preset->name }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </td>
                                                            <td>
                                                                <input type="text" name="rules[{{ $ti }}][custom_term]" class="form-control form-control-sm"
                                                                       value="{{ $row['rule']?->custom_term }}" placeholder="شرط إضافي لهذه الفصيلة...">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="d-flex justify-content-end">
                                            <button type="submit" class="btn btn-wd px-4">
                                                <i class="bi bi-check2-circle ms-1"></i> حفظ شروط فصائل {{ $entry['product']->short_label }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <div class="wd-panel">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <h3 class="wd-panel-title mb-3"><i class="bi bi-bookmark-plus-fill text-wd ms-1"></i> إضافة قالب شروط جديد</h3>
                                <form id="presetForm">
                                    <div class="mb-3"><label class="form-label">اسم القالب</label><input type="text" name="name" class="form-control" placeholder="مثال: شروط الفصائل السالبة" required></div>
                                    <div class="mb-3"><label class="form-label">نص الشروط</label><textarea name="text" class="form-control" rows="4" placeholder="اكتب نص الشرط الذي سيظهر للمريض..." required></textarea></div>
                                    <button type="submit" class="btn btn-wd w-100"><i class="bi bi-save ms-1"></i> حفظ القالب</button>
                                </form>
                            </div>
                            <div class="col-lg-7">
                                <h3 class="wd-panel-title mb-3"><i class="bi bi-bookmarks-fill text-wd ms-1"></i> مكتبة قوالب الشروط المحفوظة ({{ $pricing['presets']->count() }})</h3>
                                @forelse($pricing['presets'] as $preset)
                                    <div class="p-3 border rounded-3 mb-2 d-flex justify-content-between align-items-start gap-2 bg-light">
                                        <div>
                                            <strong class="d-block text-dark">{{ $preset->name }}</strong>
                                            <div class="small text-muted">{{ $preset->text }}</div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger js-del-preset" data-id="{{ $preset->id }}"><i class="bi bi-trash"></i></button>
                                    </div>
                                @empty
                                    <div class="text-muted small py-4 text-center">لا توجد قوالب محفوظة بعد — أضف قالباً من اليمين لتستخدمه مع أي فصيلة.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="sub-prices" role="tabpanel">
            <div class="wd-panel">
                <div class="mb-3">
                    <h2 class="wd-panel-title"><i class="bi bi-grid-3x3-gap-fill text-wd ms-1"></i> مصفوفة أسعار الفصائل لكل خيار (تخصيص الفصائل النادرة)</h2>
                    <small class="text-muted">تأخذ كل الفصائل أسعارها تلقائياً من التبويب الأول. اكتب سعراً مخصّصاً فقط في الخانة التي تريد تغييرها (مثلاً <span class="ltr">O-</span> بدون متبرعين 6,000 ج ومع متبرعين 1,200 ج) أو اترك الخانة فارغة لاستخدام السعر الافتراضي.</small>
                </div>

                <div class="nav wd-kind-pills mb-3" role="tablist">
                    @foreach($pricing['products_data'] as $idx => $entry)
                        <button type="button" role="tab" aria-selected="{{ $idx === 0 ? 'true' : 'false' }}" class="btn {{ $idx === 0 ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#prices-p-{{ $entry['product']->id }}">
                            <i class="bi {{ $entry['product']->icon }} ms-1"></i> {{ $entry['product']->short_label }}
                        </button>
                    @endforeach
                </div>

                <div class="tab-content">
                    @foreach($pricing['products_data'] as $idx => $entry)
                        <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}" id="prices-p-{{ $entry['product']->id }}">
                            @if(empty($entry['tier_headers']))
                                <div class="alert alert-light border text-center py-4 mb-0">
                                    <i class="bi bi-info-circle text-wd fs-4 d-block mb-2"></i>
                                    أضف خيارات الشراء والمتبرعين لـ <strong>{{ $entry['product']->short_label }}</strong> في التبويب الأول أولاً لتظهر هنا وتتمكن من تخصيص سعر كل فصيلة لكل خيار.
                                </div>
                            @else
                                <form class="js-prices-form">
                                    <input type="hidden" name="blood_product_id" value="{{ $entry['product']->id }}">

                                    <div class="alert alert-light border small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <span>
                                            <i class="bi bi-info-circle-fill text-wd ms-1"></i>
                                            أي خانة فارغة تستخدم السعر الافتراضي المحدد في التبويب الأول تلقائياً — عدّل فقط الفصيلة والخيار الذي تريد تخصيص سعره.
                                        </span>
                                        <button type="button" class="btn btn-sm btn-light border js-clear-matrix">
                                            <i class="bi bi-arrow-counterclockwise ms-1"></i> مسح التخصيصات (إرجاع للافتراضي)
                                        </button>
                                    </div>

                                    <div class="table-responsive mb-3">
                                        <table class="table table-wd align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th style="min-width:120px">الفصيلة</th>
                                                    @foreach($entry['tier_headers'] as $tierHead)
                                                        <th style="min-width:205px">
                                                            <div class="fw-800 text-dark small">{{ $tierHead['title'] }}</div>
                                                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                                                <span class="badge bg-light text-muted border fw-semibold" style="font-size:.7rem">{{ $tierHead['donor_label'] }}</span>
                                                                <span class="badge bg-danger-subtle text-danger fw-bold" style="font-size:.7rem">الافتراضي: {{ number_format($tierHead['default_price']) }} ج</span>
                                                            </div>
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($entry['type_rows'] as $ti => $row)
                                                    <tr>
                                                        <td>
                                                            <div class="d-inline-flex align-items-center gap-2">
                                                                <span class="badge bg-danger fs-6 ltr">{{ $row['type'] }}</span>
                                                                @if($row['is_rare'])
                                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle small">نادرة</span>
                                                                @endif
                                                            </div>
                                                            <input type="hidden" name="prices[{{ $ti }}][blood_type]" value="{{ $row['type'] }}">
                                                        </td>
                                                        @foreach($row['tier_cells'] as $cell)
                                                            <td class="js-matrix-cell">
                                                                <div class="input-group input-group-sm">
                                                                    <input type="number"
                                                                           min="0"
                                                                           max="100000"
                                                                           class="form-control fw-bold js-matrix-input {{ $cell['custom_price'] !== null ? 'border-danger text-wd' : '' }}"
                                                                           name="prices[{{ $ti }}][tier_prices][{{ $cell['tier_id'] }}]"
                                                                           value="{{ $cell['custom_price'] !== null ? $cell['custom_price'] : $cell['default_price'] }}"
                                                                           data-default="{{ $cell['default_price'] }}"
                                                                           placeholder="{{ number_format($cell['default_price']) }}">
                                                                    <span class="input-group-text">ج</span>
                                                                </div>
                                                                <div class="small mt-1 js-cell-hint">
                                                                    @if($cell['custom_price'] !== null)
                                                                        <span class="fw-bold {{ $cell['diff'] > 0 ? 'text-wd' : ($cell['diff'] < 0 ? 'text-success' : 'text-dark') }}">
                                                                            مخصّص {{ $cell['diff_label'] !== '' ? '(' . $cell['diff_label'] . ')' : '' }}
                                                                        </span>
                                                                    @else
                                                                        <span class="text-muted">افتراضي ({{ number_format($cell['default_price']) }} ج)</span>
                                                                    @endif
                                                                </div>
                                                            </td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <button type="submit" class="btn btn-wd px-5">
                                        <i class="bi bi-save ms-1"></i> حفظ مصفوفة أسعار {{ $entry['product']->short_label }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @include('Bank.parts.pricing-js')
@endpush
