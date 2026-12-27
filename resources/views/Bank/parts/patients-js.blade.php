<script>
(function () {
    const allRows = {{ Js::from($patientRows) }};

    function esc(s) {
        return $('<div>').text(String(s == null ? '' : s)).html();
    }

    const dt = WDDataTable.create({
        container: '#patientsDT',
        searchPlaceholder: 'بحث باسم العميل أو الهاتف أو المرض المزمن...',
        defaultSort: { key: 'bags', dir: 'desc' },
        emptyText: 'لا يوجد عملاء مسجلون مطابقون',
        searchMatch: (r, q) => (r.name + ' ' + r.phone + ' ' + r.blood_type + ' ' + r.city + ' ' + r.conditions.join(' ')).toLowerCase().indexOf(q) !== -1,
        columns: [
            {
                key: 'name', label: 'العميل والهاتف', sortable: true,
                render: r => '<div class="fw-bold text-dark lh-sm">' + esc(r.name) + '</div>' +
                    '<a href="tel:' + esc(r.phone) + '" class="wd-phone-sub">' +
                    '<i class="bi bi-telephone-fill"></i><span class="font-monospace" dir="ltr">' + esc(r.phone) + '</span></a>'
            },
            { key: 'blood_type', label: 'الفصيلة', sortable: true, render: r => '<span class="badge bg-danger ltr">' + esc(r.blood_type) + '</span>' },
            { key: 'city', label: 'المحافظة', sortable: true, render: r => esc(r.city) },
            {
                key: 'conditions', label: 'الأمراض المزمنة', sortable: false,
                render: r => r.conditions.length
                    ? '<div class="d-flex flex-wrap gap-1">' + r.conditions.map(c => '<span class="wd-chip red py-0 px-2 small">' + esc(c) + '</span>').join('') + '</div>'
                    : '<span class="text-muted small">لا يوجد</span>'
            },
            { key: 'orders', label: 'الطلبات', sortable: true, sortValue: r => r.orders, render: r => '<strong>' + r.orders + '</strong>' },
            { key: 'bags', label: 'الأكياس المسلّمة', sortable: true, sortValue: r => r.bags, render: r => '<strong class="text-wd">' + r.bags + '</strong>' },
            { key: 'amount', label: 'الإجمالي (ج.م)', sortable: true, sortValue: r => r.amount, render: r => '<strong class="text-success">' + Number(r.amount).toLocaleString('ar-EG') + ' ج</strong>' }
        ]
    });

    function applyFilters() {
        const type = $('#patType').val();
        const chronic = $('#patChronic').val();
        $('#resetPatFilters').toggleClass('d-none', type === 'all' && chronic === 'all');
        dt.setData(allRows.filter(r => {
            if (type !== 'all' && r.blood_type !== type) return false;
            if (chronic === 'any_chronic' && r.conditions.length === 0) return false;
            if (chronic.indexOf('cond_') === 0) {
                const cid = Number(chronic.replace('cond_', ''));
                if (!r.condition_ids.includes(cid)) return false;
            }
            return true;
        }));
    }

    $('#patType, #patChronic').on('change', applyFilters);
    $('#resetPatFilters').on('click', function () {
        $('#patType').val('all');
        $('#patChronic').val('all');
        applyFilters();
    });
    applyFilters();
})();
</script>
