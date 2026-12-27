<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    Chart.defaults.font.family = 'Cairo, sans-serif';
    const charts = {{ Js::from($data['charts']) }};
    const kpis = {{ Js::from($data['kpis']) }};

    new Chart(document.getElementById('chartRevOrders'), {
        type: 'bar',
        data: {
            labels: charts.revenue.labels.length ? charts.revenue.labels : ['لا توجد بيانات'],
            datasets: [
                {
                    type: 'line',
                    label: 'الإيراد المحصّل (ج.م)',
                    data: charts.revenue.values.length ? charts.revenue.values : [0],
                    borderColor: '#C62828',
                    backgroundColor: 'rgba(198, 40, 40, 0.1)',
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    type: 'bar',
                    label: 'عدد الطلبات',
                    data: (charts.revenue.orders && charts.revenue.orders.length) ? charts.revenue.orders : [0],
                    backgroundColor: 'rgba(25, 118, 210, 0.25)',
                    borderColor: '#1976D2',
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 28,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: { position: 'right', beginAtZero: true, title: { display: true, text: 'ج.م' } },
                y1: { position: 'left', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { stepSize: 1 } }
            }
        }
    });

    new Chart(document.getElementById('chartByKind'), {
        type: 'doughnut',
        data: {
            labels: charts.products.labels.length ? charts.products.labels : ['لا توجد بيانات'],
            datasets: [{
                data: charts.products.values.length ? charts.products.values : [1],
                backgroundColor: ['#C62828', '#1976D2', '#0288D1', '#7B1FA2', '#E08A00', '#1B8A5A', '#546E7A'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: { legend: { position: 'bottom' } }
        }
    });

    new Chart(document.getElementById('chartByType'), {
        type: 'bar',
        data: {
            labels: charts.types.labels,
            datasets: [{
                label: 'وحدات مسحوبة',
                data: charts.types.values,
                backgroundColor: charts.types.labels.map(t => t.indexOf('-') !== -1 ? '#881337' : '#C62828'),
                borderRadius: 8,
                maxBarThickness: 36
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });

    new Chart(document.getElementById('chartFinancials'), {
        type: 'bar',
        data: {
            labels: ['محصّل فعلياً', 'متوقع (نشط)', 'ملغي'],
            datasets: [{
                data: [kpis.collected_revenue || 0, kpis.expected_revenue || 0, kpis.cancelled_revenue || 0],
                backgroundColor: ['#1B8A5A', '#E08A00', '#DC2626'],
                borderRadius: 8,
                maxBarThickness: 28
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });
})();
</script>
