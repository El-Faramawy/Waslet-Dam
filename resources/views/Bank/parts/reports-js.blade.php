<script>
(function () {
    const allLogs = {{ Js::from($logRows) }};

    function esc(s) {
        return $('<div>').text(String(s == null ? '' : s)).html();
    }

    function statusBadge(st) {
        const map = {
            pending: ['bg-warning text-dark', 'قيد الانتظار'],
            accepted: ['bg-info text-white', 'مقبول'],
            done: ['bg-success text-white', 'تم التسليم'],
            cancelled: ['bg-danger text-white', 'ملغي']
        };
        const m = map[st] || ['bg-secondary text-white', st];
        return '<span class="badge ' + m[0] + '">' + m[1] + '</span>';
    }

    const finDT = WDDataTable.create({
        container: '#repFinTxDT',
        searchPlaceholder: 'بحث بالكود أو اسم العميل...',
        defaultSort: { key: 'created_ts', dir: 'desc' },
        emptyText: 'لا توجد معاملات مالية مطابقة',
        searchMatch: (r, q) => (r.code + ' ' + r.patient_name + ' ' + r.phone + ' ' + r.items_text).toLowerCase().indexOf(q) !== -1,
        columns: [
            { key: 'code', label: 'الكود', sortable: true, render: r => '<span class="font-monospace fw-bold text-wd">' + esc(r.code) + '</span>' },
            {
                key: 'patient_name', label: 'العميل', sortable: true,
                render: r => '<div class="fw-bold">' + esc(r.patient_name) + '</div><small class="text-muted font-monospace" dir="ltr">' + esc(r.phone) + '</small>'
            },
            { key: 'items_text', label: 'البنود', sortable: false, render: r => '<span class="small">' + esc(r.items_text) + '</span>' },
            { key: 'total_amount', label: 'المبلغ (ج.م)', sortable: true, sortValue: r => r.total_amount, render: r => '<strong class="text-success">' + Number(r.total_amount).toLocaleString('ar-EG') + ' ج</strong>' },
            { key: 'status', label: 'الحالة', sortable: true, render: r => statusBadge(r.status) },
            { key: 'created_ts', label: 'التاريخ', sortable: true, sortValue: r => r.created_ts, render: r => '<span class="small text-muted">' + esc(r.created_at) + '</span>' }
        ]
    });

    const logDT = WDDataTable.create({
        container: '#repLogDT',
        searchPlaceholder: 'بحث في سجل العمليات بالكود أو الاسم أو المشتق...',
        defaultSort: { key: 'created_ts', dir: 'desc' },
        emptyText: 'لا توجد عمليات مطابقة',
        searchMatch: (r, q) => (r.code + ' ' + r.patient_name + ' ' + r.phone + ' ' + r.items_text).toLowerCase().indexOf(q) !== -1,
        columns: [
            { key: 'code', label: 'الكود', sortable: true, render: r => '<span class="font-monospace fw-bold text-wd">' + esc(r.code) + '</span>' },
            {
                key: 'patient_name', label: 'العميل / الهاتف', sortable: true,
                render: r => '<div class="fw-bold">' + esc(r.patient_name) + (r.is_registered ? ' <span class="badge bg-info-subtle text-info">مسجل</span>' : '') + '</div>' +
                    '<div class="small text-muted font-monospace" dir="ltr">' + esc(r.phone) + '</div>'
            },
            { key: 'source', label: 'المصدر', sortable: true, render: r => r.source === 'request' ? 'طلب موحّد' : 'حجز مباشر' },
            { key: 'items_text', label: 'البنود', sortable: false, render: r => '<span class="small">' + esc(r.items_text) + '</span>' },
            { key: 'total_bags', label: 'الأكياس', sortable: true, sortValue: r => r.total_bags, render: r => '<strong>' + r.total_bags + '</strong>' },
            { key: 'total_amount', label: 'المبلغ', sortable: true, sortValue: r => r.total_amount, render: r => '<strong>' + Number(r.total_amount).toLocaleString('ar-EG') + ' ج</strong>' },
            { key: 'status', label: 'الحالة', sortable: true, render: r => statusBadge(r.status) },
            { key: 'created_ts', label: 'التاريخ', sortable: true, sortValue: r => r.created_ts, render: r => '<span class="small text-muted">' + esc(r.created_at) + '</span>' }
        ]
    });

    function applyFilters() {
        const prod = $('#repProd').val();
        const type = $('#repType').val();
        const st = $('#repStatus').val();
        const cust = $('#repCustomer').val();
        const filtered = allLogs.filter(r => {
            if (prod !== 'all' && !r.product_ids.includes(Number(prod))) return false;
            if (type !== 'all' && !r.blood_types.includes(type)) return false;
            if (st !== 'all' && r.status !== st) return false;
            if (cust === 'registered' && !r.is_registered) return false;
            if (cust === 'guest' && r.is_registered) return false;
            return true;
        });
        finDT.setData(filtered);
        logDT.setData(filtered);
    }

    $('#repProd, #repType, #repStatus, #repCustomer').on('change', applyFilters);
    applyFilters();
})();
</script>
