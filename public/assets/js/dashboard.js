/**
 * assets/js/dashboard.js
 * Mengambil data dashboard via AJAX dan merender stat card, chart, serta list realtime.
 * Auto-refresh setiap 5 detik agar data selalu up to date.
 */

(function () {
    'use strict';

    let cpuRamChart = null;

    function loadStats() {
        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=stats')
            .then(function (res) {
                const d = res.data;
                setText('statTotalDevices', d.total_devices);
                setText('statOnlineDevices', d.online_devices);
                setText('statOfflineDevices', d.offline_devices);
                setText('statTotalEmployees', d.total_employees);
                setText('statTotalCommands', d.total_commands);
                setText('statActiveAlerts', d.active_alerts);
            })
            .catch(function (err) {
                console.error('Gagal memuat statistik dashboard:', err.message);
            });
    }

    function loadTrend() {
        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=trend')
            .then(function (res) {
                renderTrendChart(res.data);
            })
            .catch(function (err) {
                console.error('Gagal memuat data tren:', err.message);
            });
    }

    function renderTrendChart(rows) {
        const cpuCtx = document.getElementById('trendChart');
        if (!cpuCtx) {
            return;
        }

        const ctx = cpuCtx.getContext('2d');
        const trendRows = Array.isArray(rows) ? rows : [];
        const labels = trendRows.map(function (row) { return row.hour_label || '-'; });
        const onlineData = trendRows.map(function (row) {
            const value = Number(row.online_devices);
            return Number.isFinite(value) ? value : 0;
        });
        const offlineData = trendRows.map(function (row) {
            const value = Number(row.offline_devices);
            return Number.isFinite(value) ? value : 0;
        });

        // Gradient Biru Presisi (Perangkat Online)
        const gradientOnline = ctx.createLinearGradient(0, 0, 0, 300);
        gradientOnline.addColorStop(0, 'rgba(37, 99, 235, 0.9)');
        gradientOnline.addColorStop(0.7, 'rgba(59, 130, 246, 0.45)');
        gradientOnline.addColorStop(1, 'rgba(59, 130, 246, 0.04)');

        // Gradient Abu-Abu Soft (Perangkat Offline)
        const gradientOffline = ctx.createLinearGradient(0, 0, 0, 300);
        gradientOffline.addColorStop(0, 'rgba(148, 163, 184, 0.5)');
        gradientOffline.addColorStop(1, 'rgba(226, 232, 240, 0.05)');

        if (cpuRamChart) {
            cpuRamChart.data.labels = labels;
            cpuRamChart.data.datasets[0].data = onlineData;
            cpuRamChart.data.datasets[1].data = offlineData;
            cpuRamChart.update();
            return;
        }

        cpuRamChart = new Chart(cpuCtx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Perangkat Online',
                        data: onlineData,
                        borderColor: '#2563eb',
                        backgroundColor: gradientOnline,
                        borderWidth: 2.5,
                        pointRadius: 2,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#2563eb',
                        pointHoverBackgroundColor: '#2563eb',
                        pointHoverBorderColor: '#ffffff',
                        pointHoverBorderWidth: 2,
                        tension: 0.4,
                        fill: true,
                    },
                    {
                        label: 'Perangkat Offline',
                        data: offlineData,
                        borderColor: '#94a3b8',
                        backgroundColor: gradientOffline,
                        borderWidth: 2,
                        borderDash: [5, 5],
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: '#94a3b8',
                        pointHoverBorderColor: '#ffffff',
                        pointHoverBorderWidth: 2,
                        tension: 0.4,
                        fill: true,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                scales: {
                    x: {
                        display: true,
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            color: '#94a3b8',
                            font: {
                                size: 11,
                                weight: '500'
                            },
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 12
                        }
                    },
                    y: {
                        display: true,
                        beginAtZero: true,
                        suggestedMax: 5,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.6)',
                            drawBorder: false
                        },
                        ticks: {
                            stepSize: 1,
                            precision: 0,
                            color: '#94a3b8',
                            font: { size: 11, weight: '500' }
                        }
                    },
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,  /* Indikator bundar di legend */
                            boxWidth: 8,
                            padding: 15,
                            color: '#64748b',
                            font: { size: 12, weight: '600' }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleColor: '#f8fafc',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 12,
                        displayColors: true
                    },
                }
            },
        });
    }

    function loadActivity() {
        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=activity')
            .then(function (res) {
                const container = document.getElementById('recentActivityList');
                if (!container) return;

                if (res.data.length === 0) {
                    container.innerHTML = '<li class="text-muted small text-center py-3">Belum ada aktivitas</li>';
                    return;
                }

                container.innerHTML = res.data.map(function (a) {
                    return '<li>' +
                        '<div class="activity-icon"><i class="bi bi-dot"></i></div>' +
                        '<div>' +
                        '<div>' + window.edmmsEscapeHtml(a.description) + '</div>' +
                        '<div class="activity-time">' + window.edmmsEscapeHtml(a.user_name || 'System') + ' &middot; ' + window.edmmsEscapeHtml(a.created_at) + '</div>' +
                        '</div>' +
                        '</li>';
                }).join('');
            })
            .catch(function (err) {
                console.error('Gagal memuat recent activity:', err.message);
            });
    }

    function loadRecentCommands() {
        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=commands')
            .then(function (res) {
                const container = document.getElementById('recentCommandsList');
                if (!container) return;

                if (res.data.length === 0) {
                    container.innerHTML = '<li class="text-muted small text-center py-3">Belum ada command</li>';
                    return;
                }

                const statusColor = { pending: 'warning', sent: 'info', executed: 'success', failed: 'danger' };

                container.innerHTML = res.data.map(function (c) {
                    const color = statusColor[c.status] || 'secondary';
                    return '<li>' +
                        '<div class="activity-icon"><i class="bi bi-terminal"></i></div>' +
                        '<div class="flex-grow-1">' +
                        '<div>' + window.edmmsEscapeHtml(c.hostname) + ' &mdash; <strong>' + window.edmmsEscapeHtml(c.command_type) + '</strong></div>' +
                        '<div class="activity-time">' + window.edmmsEscapeHtml(c.user_name || 'System') + ' &middot; ' + window.edmmsEscapeHtml(c.created_at) + '</div>' +
                        '</div>' +
                        '<span class="badge bg-' + color + '">' + window.edmmsEscapeHtml(c.status) + '</span>' +
                        '</li>';
                }).join('');
            })
            .catch(function (err) {
                console.error('Gagal memuat recent commands:', err.message);
            });
    }

    function loadRecentDevices() {
        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=devices')
            .then(function (res) {
                const container = document.getElementById('recentDevicesList');
                if (!container) return;

                if (res.data.length === 0) {
                    container.innerHTML = '<div class="text-muted small text-center py-3">Belum ada device</div>';
                    return;
                }

                container.innerHTML = res.data.map(function (d) {
                    const badge = d.status === 'online'
                        ? '<span class="badge bg-success">Online</span>'
                        : '<span class="badge bg-secondary">Offline</span>';
                    return '<div class="recent-device-item">' +
                        '<div>' +
                        '<div class="fw-semibold">' + window.edmmsEscapeHtml(d.hostname) + '</div>' +
                        '<div class="text-muted small">' + window.edmmsEscapeHtml(d.employee_name || '-') + ' &middot; ' + window.edmmsEscapeHtml(d.ip_address || '-') + '</div>' +
                        '</div>' +
                        badge +
                        '</div>';
                }).join('');
            })
            .catch(function (err) {
                console.error('Gagal memuat recent devices:', err.message);
            });
    }

    function loadRecentAlerts() {
        window.edmmsFetch(window.edmmsBaseUrl + '/ajax/dashboard?action=alerts_summary')
            .then(function (res) {
                const container = document.getElementById('recentAlertsList');
                if (!container) return;

                const alerts = Array.isArray(res.data?.alerts) ? res.data.alerts : [];
                if (alerts.length === 0) {
                    container.innerHTML = '<li class="text-muted small text-center py-3">Belum ada alert aktif</li>';
                    return;
                }

                container.innerHTML = alerts.map(function (a) {
                    const badgeClass = a.severity === 'critical' ? 'danger' : a.severity === 'warning' ? 'warning' : 'info';
                    return '<li>' +
                        '<div class="activity-icon"><i class="bi bi-bell-fill text-' + badgeClass + '"></i></div>' +
                        '<div>' +
                        '<div>' + window.edmmsEscapeHtml(a.message) + '</div>' +
                        '<div class="activity-time">' + window.edmmsEscapeHtml(a.hostname || '-') + ' &middot; ' + window.edmmsEscapeHtml(a.created_at) + '</div>' +
                        '</div>' +
                        '<span class="badge bg-' + badgeClass + '">' + window.edmmsEscapeHtml(a.severity) + '</span>' +
                        '</li>';
                }).join('');
            })
            .catch(function (err) {
                console.error('Gagal memuat recent alerts:', err.message);
            });
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    function setWidth(id, percent) {
        const el = document.getElementById(id);
        if (el) el.style.width = Math.min(100, Math.max(0, percent)) + '%';
    }

    function refreshAll() {
        loadStats();
        loadTrend();
        loadActivity();
        loadRecentCommands();
        loadRecentDevices();
        loadRecentAlerts();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('statTotalDevices')) {
            return; // Bukan halaman dashboard
        }
        refreshAll();
        setInterval(refreshAll, 5000);
    });
})();