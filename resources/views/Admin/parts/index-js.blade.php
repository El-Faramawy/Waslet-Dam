<script>
$(function () {
    if (typeof ApexCharts === 'undefined') {
        return;
    }

    var stockByType = {{ \Illuminate\Support\Js::from($stats['stock_by_type'] ?? []) }};
    var stockLabels = Object.keys(stockByType);
    var stockValues = Object.values(stockByType);
    var barColors = stockLabels.map(function (label) {
        return label.indexOf('-') !== -1 ? '#881337' : '#C62828';
    });

    var stockChartEl = document.querySelector('#stockByTypeChart');
    if (stockChartEl) {
        new ApexCharts(stockChartEl, {
            chart: { type: 'bar', height: 310, fontFamily: 'Cairo, sans-serif', toolbar: { show: false } },
            series: [{ name: 'عدد الأكياس المتاحة', data: stockValues }],
            colors: barColors,
            plotOptions: { bar: { distributed: true, borderRadius: 8, columnWidth: '48%', dataLabels: { position: 'top' } } },
            dataLabels: { enabled: true, offsetY: -20, style: { fontSize: '12px', fontWeight: 700, colors: ['#0F172A'] } },
            legend: { show: false },
            xaxis: { categories: stockLabels, labels: { style: { fontSize: '13px', fontWeight: 700, colors: '#1E293B' } } },
            yaxis: { labels: { style: { fontSize: '12px', colors: '#64748B' } } },
            grid: { borderColor: '#F1F5F9', strokeDashArray: 4 },
            tooltip: { y: { formatter: function (val) { return val + ' كيس'; } } }
        }).render();
    }

    var bookingSummary = {{ \Illuminate\Support\Js::from($stats['booking_summary'] ?? []) }};
    var statusSeries = [
        Number(bookingSummary.pending || 0),
        Number(bookingSummary.accepted || 0),
        Number(bookingSummary.done || 0),
        Number(bookingSummary.cancelled || 0)
    ];
    var totalBookings = statusSeries.reduce(function (a, b) { return a + b; }, 0);
    var donutEl = document.querySelector('#bookingsStatusDonutChart');

    if (donutEl) {
        if (totalBookings === 0) {
            donutEl.innerHTML = '<div class="d-flex flex-column align-items-center justify-content-center text-muted" style="height:290px;"><i class="fe fe-calendar mb-2" style="font-size:32px;opacity:.45;"></i><span>لا توجد حجوزات للعرض بعد</span></div>';
        } else {
            new ApexCharts(donutEl, {
                chart: { type: 'donut', height: 310, fontFamily: 'Cairo, sans-serif' },
                series: statusSeries,
                labels: ['قيد الانتظار', 'مقبول', 'مكتمل', 'ملغي'],
                colors: ['#F59E0B', '#0284C7', '#059669', '#C62828'],
                stroke: { width: 2, colors: ['#ffffff'] },
                legend: { position: 'bottom', fontSize: '12.5px', fontWeight: 700 },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '64%',
                            labels: { show: true, total: { show: true, label: 'الإجمالي', fontSize: '13px', fontWeight: 700, color: '#64748B' } }
                        }
                    }
                },
                dataLabels: { enabled: true, formatter: function (val) { return Math.round(val) + '%'; } }
            }).render();
        }
    }
});
</script>
