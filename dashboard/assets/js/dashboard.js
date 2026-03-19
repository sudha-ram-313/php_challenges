/**
 * Salt & Fuessel Dashboard — Charts & UI
 */

const SF = {
    RED:    '#E82C1E',
    NAVY:   '#1B2B4A',
    GREY:   '#DEE2E6',
    SUCCESS:'#1A8A4A',
    WARN:   '#C97A00',
};

Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#6C757D';

// ---- Revenue bar chart (Overview & Revenue page) ----
if (window.SF_CHARTS?.revenue) {
    const ctx = document.getElementById('revenueChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: SF_CHARTS.revenue.labels,
                datasets: [{
                    label: 'Revenue ($)',
                    data: SF_CHARTS.revenue.data,
                    backgroundColor: SF.RED + 'CC',
                    borderColor: SF.RED,
                    borderWidth: 2,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: SF.GREY + '55' },
                        ticks: { callback: v => '$' + (v >= 1000 ? (v/1000).toFixed(0) + 'k' : v) }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }
}

// ---- Revenue bar chart (Revenue page — 12 months) ----
if (window.SF_CHARTS?.revenueBar) {
    const ctx = document.getElementById('revenueBarChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: SF_CHARTS.revenueBar.labels,
                datasets: [
                    {
                        label: 'Paid',
                        data: SF_CHARTS.revenueBar.paid,
                        backgroundColor: SF.SUCCESS + 'CC',
                        borderColor: SF.SUCCESS,
                        borderRadius: 4,
                    },
                    {
                        label: 'Total Billed',
                        data: SF_CHARTS.revenueBar.data,
                        backgroundColor: SF.RED + '33',
                        borderColor: SF.RED,
                        borderWidth: 2,
                        borderRadius: 4,
                        type: 'line',
                        fill: false,
                        tension: 0.3,
                        pointRadius: 3,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: v => '$' + (v >= 1000 ? (v/1000).toFixed(0) + 'k' : v) }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }
}

// ---- Revenue by type doughnut ----
if (window.SF_CHARTS?.revType) {
    const ctx = document.getElementById('revTypePie');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: SF_CHARTS.revType.labels,
                datasets: [{
                    data: SF_CHARTS.revType.data,
                    backgroundColor: [SF.RED, SF.NAVY, SF.WARN],
                    borderWidth: 0,
                    hoverOffset: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' $' + ctx.parsed.toLocaleString()
                        }
                    }
                }
            }
        });
    }
}

// ---- Mobile sidebar toggle ----
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggle  = document.getElementById('sidebarToggle');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', e => {
            if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }
});
