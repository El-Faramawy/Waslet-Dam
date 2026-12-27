<div class="row g-3">
    <div class="col-md-6">
        <div class="p-3 bg-light rounded border">
            <small class="text-muted d-block">كود الحجز:</small>
            <strong class="font-monospace">{{ $booking->code }}</strong>
            <hr class="my-2">
            <small class="text-muted d-block">بنك الدم:</small>
            <strong>{{ $booking->bloodBank?->name ?? '-' }}</strong>
            <div class="small text-muted">{{ $booking->city?->name ?? $booking->bloodBank?->city?->name ?? '-' }}</div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="p-3 bg-light rounded border">
            <small class="text-muted d-block">بيانات المريض:</small>
            <strong>{{ $booking->patient_name }}</strong>
            <div class="small text-muted font-monospace dir-ltr">{{ $booking->phone }}</div>
            @if($booking->hospital)
                <div class="small text-secondary mt-1">{{ $booking->hospital }}</div>
            @endif
        </div>
    </div>

    <div class="col-12 mt-3">
        <h6 class="fw-bold mb-2">تفاصيل البنود المطلوبة</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>المشتق</th>
                        <th>الفصيلة</th>
                        <th>العدد</th>
                        <th>سعر الوحدة</th>
                        <th>الإجمالي</th>
                        <th>المتبرعون</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($booking->items as $item)
                        <tr>
                            <td>{{ $item->bloodProduct?->label ?? '-' }}</td>
                            <td><span class="badge badge-danger">{{ $item->blood_type }}</span></td>
                            <td>{{ $item->bags }}</td>
                            <td>{{ number_format($item->unit_price) }} ج</td>
                            <td>{{ number_format($item->subtotal) }} ج</td>
                            <td>{{ $item->donors_required }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted">لا توجد بنود مسجلة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-12 mt-3">
        <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded border">
            <div>
                <span class="text-muted">إجمالي الأكياس:</span>
                <strong class="mr-1">{{ $booking->total_bags }}</strong>
                <span class="text-muted mr-3">المتبرعون المطلوبون:</span>
                <strong>{{ $booking->donors_required }}</strong>
            </div>
            <div class="h5 mb-0 text-primary">
                {{ number_format($booking->total_amount) }} ج
            </div>
        </div>
    </div>

    <div class="col-12 mt-3">
        <h6 class="fw-bold mb-2">حالة التقييمات المتبادلة (سرية 24 ساعة)</h6>
        @php
            $revealed = $booking->completed_at !== null && $booking->completed_at->lte(now()->subHours(24));
        @endphp
        @if($booking->ratings->isEmpty())
            <div class="text-muted small">لم يتم تسجيل تقييمات على هذا الحجز بعد.</div>
        @else
            <div class="row">
                @foreach($booking->ratings as $rating)
                    <div class="col-md-6 mb-2">
                        <div class="p-2 border rounded bg-white">
                            <div class="d-flex justify-content-between">
                                <span class="badge badge-info">{{ $rating->rater_type === 'bank' ? 'بنك الدم -> عميل' : 'عميل -> بنك الدم' }}</span>
                                @if($revealed)
                                    <strong class="text-warning">{{ $rating->score }} / 5 ★</strong>
                                @else
                                    <span class="badge badge-warning">محجوب (24 ساعة)</span>
                                @endif
                            </div>
                            <div class="small text-muted mt-1">
                                {{ $revealed ? ($rating->comment ?: 'بدون تعليق') : 'يظهر بعد اكتمال 24 ساعة من التسليم.' }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
