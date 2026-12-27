@props([
    'id',
    'formId',
    'title',
    'bookingInputId' => 'rateBookingId',
    'codeSpanId' => 'rateCode',
    'submitText' => 'إرسال التقييم',
    'placeholder' => 'ملاحظة أو تعليق اختياري...',
])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-800">{{ $title }} <span id="{{ $codeSpanId }}" class="font-monospace text-wd"></span></h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <form id="{{ $formId }}">
                <input type="hidden" id="{{ $bookingInputId }}">
                <div class="modal-body">
                    <div class="alert alert-warning small">تقييم سري لمدة 24 ساعة — لا يظهر لأي طرف إلا بعد اكتمال المدة.</div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">التقييم</label>
                        <select name="score" class="form-select" required>
                            <option value="5">5 نجوم — ممتاز</option>
                            <option value="4">4 نجوم — جيد جداً</option>
                            <option value="3">3 نجوم — جيد</option>
                            <option value="2">2 نجمتان — مقبول</option>
                            <option value="1">1 نجمة — ضعيف</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">تعليق (اختياري)</label>
                        <textarea name="comment" class="form-control" rows="3" maxlength="300" placeholder="{{ $placeholder }}"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-wd">{{ $submitText }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
