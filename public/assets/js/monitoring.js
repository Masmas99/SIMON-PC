/**
 * assets/js/monitoring.js
 * Logic monitoring realtime dan history device.
 */

(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';
    let monitoringTrendChart = null;

    function fetchJson(url, options = {}) {
        return fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            ...options,
        }).then(async (response) => {
            const json = await response.json();
            if (!response.ok || json.success === false) {
                throw new Error(json.message || 'Terjadi kesalahan server.');
            }
            return json.data;
        });
    }

    function setText(id, value) {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = value;
        }
    }

    function setProgress(id, percent) {
        const el = document.getElementById(id);
        if (el) {
            el.style.width = `${Math.min(100, Math.max(0, percent))}%`;
        }
    }

    function formatNumber(value, suffix = '') {
        if (value === null || value === undefined || value === '') {
            return '-';
        }
        if (typeof value === 'number') {
            return `${value}${suffix}`;
        }
        return `${value}${suffix}`;
    }

    function formatDateTime(value) {
        if (!value) {
            return '-';
        }
        return value.replace('T', ' ').replace('Z', '');
    }

    function renderStatusBadge(status) {
        if (status === 'online') {
            return '<span class="badge bg-success">Online</span>';
        }
        return '<span class="badge bg-danger">Offline</span>';
    }

    function renderBatteryHtml(batteryText) {
        if (!batteryText || batteryText === '-') {
            return '-';
        }
        const match = String(batteryText).match(/-?\d+(\.\d+)?/);
        if (!match) {
            return escapeHtml(batteryText);
        }
        const pct = parseFloat(match[0]);
        if (Number.isFinite(pct) && pct <= 20) {
            return `<span class="text-danger fw-semibold">${escapeHtml(batteryText)} (Rendah)</span>`;
        }
        return escapeHtml(batteryText);
    }

    function loadMonitoringSummary() {
        const url = `${baseUrl}/ajax/monitoring?action=summary`;
        fetchJson(url)
            .then((data) => {
                setText('monitorTotalDevices', data.total_devices);
                setText('monitorOnlineDevices', data.online_devices);
                setText('monitorOfflineDevices', data.offline_devices);
                setText('monitorAvgCpu', `${data.avg_cpu}%`);
                setText('monitorAvgRam', `${data.avg_ram}%`);
                setText('monitorAvgDisk', `${data.avg_disk}%`);
                setProgress('monitorBarCpu', data.avg_cpu);
                setProgress('monitorBarRam', data.avg_ram);
                setProgress('monitorBarDisk', data.avg_disk);
            })
            .catch((error) => {
                console.error('Gagal memuat ringkasan monitoring:', error.message);
            });
    }

    function renderMonitoringTable(rows) {
        const cardsContainer = document.getElementById('monitoringCards');
        const emptyState = document.getElementById('monitoringEmptyState');
        if (!cardsContainer || !emptyState) {
            return;
        }

        if (!Array.isArray(rows) || rows.length === 0) {
            cardsContainer.innerHTML = '';
            emptyState.textContent = 'Tidak ada device monitoring.';
            emptyState.classList.remove('d-none');
            return;
        }

        emptyState.classList.add('d-none');

        const sortedRows = [...rows].sort((a, b) => {
            const aRank = String(a.status || '').toLowerCase() === 'online' ? 0 : 1;
            const bRank = String(b.status || '').toLowerCase() === 'online' ? 0 : 1;
            return aRank - bRank;
        });

        cardsContainer.innerHTML = sortedRows.map((row) => {
            const isOnline = String(row.status || '').toLowerCase() === 'online';
            const statusClass = isOnline ? 'is-online' : 'is-offline';
            const statusLabel = isOnline ? 'Online' : 'Offline';
            const screenshotUrl = row.screenshot_path ? getScreenshotUrl(row.screenshot_path) : '';
            const previewContent = screenshotUrl
                ? `<img src="${escapeHtml(screenshotUrl)}" alt="${escapeHtml(row.hostname || 'Device')}" class="monitor-device-thumb" loading="lazy">`
                : '<div class="monitor-device-thumb placeholder">No Image</div>';

            return `
                <div class="monitor-device-card ${statusClass}">
                    <div class="monitor-device-banner">${previewContent}</div>
                    <div class="monitor-device-body text-center">
                        <div class="monitor-device-title mb-2">${escapeHtml(row.hostname || 'Unknown')}</div>
                        <button type="button" class="btn btn-sm btn-primary btn-device-detail w-100" data-id="${escapeHtml(row.id)}" data-hostname="${escapeHtml(row.hostname)}" data-ip="${escapeHtml(row.ip_address || '-') }" data-status="${escapeHtml(row.status || '-') }" data-cpu="${escapeHtml(formatNumber(row.cpu_usage, '%'))}" data-ram="${escapeHtml(formatNumber(row.ram_usage, '%'))}" data-battery="${escapeHtml(formatNumber(row.battery_percent, '%'))}">View Detail</button>
                        <div class="monitor-device-footer">
                            <span class="monitor-device-status-note ${statusClass}">
                                <span class="monitor-status-dot"></span>
                                <span>${statusLabel}</span>
                            </span>
                        </div>
                    </div>
                </div>`;
        }).join('');
    }

    function getScreenshotUrl(path) {
        if (!path) {
            return '';
        }

        const normalizedBaseUrl = baseUrl || window.location.origin;
        const baseUrlObj = new URL(normalizedBaseUrl, window.location.origin);

        if (/^https?:\/\//i.test(path)) {
            try {
                const url = new URL(path);
                if (url.origin === baseUrlObj.origin && url.pathname.startsWith(baseUrlObj.pathname)) {
                    return `${baseUrlObj.origin}${url.pathname}`;
                }
            } catch (error) {
                return path;
            }
            return path;
        }

        if (path.startsWith('/')) {
            return path;
        }

        return `${normalizedBaseUrl.replace(/\/+$/, '')}/${path.replace(/^\/+/, '')}`;
    }

    function addCacheBuster(url) {
        if (!url) {
            return url;
        }

        try {
            const parsedUrl = new URL(url, window.location.href);
            parsedUrl.searchParams.set('_', Date.now().toString());
            return parsedUrl.toString();
        } catch (error) {
            return `${url}${url.includes('?') ? '&' : '?'}_=${Date.now()}`;
        }
    }

    function fetchScreenshot(deviceId) {
        const url = `${baseUrl}/ajax/monitoring?action=screenshot&device_id=${encodeURIComponent(deviceId)}`;
        return fetchJson(url);
    }

    function showScreenshotModal(data, hostname, details = {}) {
        const image = document.getElementById('screenshotPreviewImage');
        const caption = document.getElementById('screenshotPreviewCaption');
        const container = document.getElementById('screenshotPreviewContainer');
        const detailsContainer = document.getElementById('screenshotDetails');
        if (!image || !caption || !container || !detailsContainer) {
            return;
        }

        const statusHtml = details.status ? renderStatusBadge(details.status.toLowerCase()) : '-';

        detailsContainer.innerHTML = `
            <div class="col-6 col-md-4">
                <div class="fw-bold">Hostname</div>
                <div>${escapeHtml(hostname || '-')}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="fw-bold">IP Address</div>
                <div>${escapeHtml(details.ipAddress || '-')}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="fw-bold">Status</div>
                <div>${statusHtml}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="fw-bold">CPU</div>
                <div>${escapeHtml(details.cpu || '-')}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="fw-bold">RAM</div>
                <div>${escapeHtml(details.ram || '-')}</div>
            </div>
            <div class="col-6 col-md-4">
                <div class="fw-bold">Battery</div>
                <div>${renderBatteryHtml(details.battery)}</div>
            </div>
        `;

        const screenshotUrl = addCacheBuster(data.file_url || getScreenshotUrl(data.file_path || ''));
        container.innerHTML = '';
        container.appendChild(image);
        image.setAttribute('loading', 'eager');
        image.setAttribute('decoding', 'sync');
        image.style.display = 'none';
        image.src = '';
        image.alt = `Screenshot ${hostname}`;

        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('screenshotModal'));
        modal.show();

        const capturedText = data.captured_at ? `${formatDateTime(data.captured_at)} WIB` : '-';

        if (!screenshotUrl) {
            container.innerHTML = '<div class="text-muted">Screenshot tidak tersedia untuk device ini.</div>';
            caption.textContent = `Device: ${hostname}`;
            return;
        }

        image.onload = function () {
            image.style.display = '';
            caption.textContent = `Device: ${hostname} · Captured at: ${capturedText}.`;
        };

        image.onerror = function () {
            image.style.display = 'none';
            container.innerHTML = '';

            const message = document.createElement('div');
            message.className = 'text-muted';
            message.textContent = 'Gagal memuat screenshot. Pastikan file screenshot ada di server.';

            const link = document.createElement('a');
            link.href = screenshotUrl;
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'Buka gambar di tab baru';
            link.className = 'd-block mt-2';

            container.appendChild(message);
            container.appendChild(link);
            caption.textContent = `Device: ${hostname} · Captured at: ${capturedText}.`;
        };

        image.src = screenshotUrl;

    }

    function loadMonitoringTable() {
        const url = `${baseUrl}/ajax/monitoring?action=devices`;
        fetchJson(url)
            .then(renderMonitoringTable)
            .catch((error) => {
                console.error('Gagal memuat daftar device monitoring:', error.message);
            });
    }

    // ==========================================
    // RENDER TREND CHART (DISESUAIKAN DENGAN DASHBOARD)
    // ==========================================
    function renderTrend(rows) {
        const canvas = document.getElementById('monitorTrendChart');
        if (!canvas) {
            return;
        }

        const ctx = canvas.getContext('2d');
        const trendRows = Array.isArray(rows) ? rows : [];
        const labels = trendRows.map((row) => escapeHtml(row.hour_label || '-'));
        const cpuData = trendRows.map((row) => {
            const value = Number(row.avg_cpu);
            return Number.isFinite(value) ? value : null;
        });
        const ramData = trendRows.map((row) => {
            const value = Number(row.avg_ram);
            return Number.isFinite(value) ? value : null;
        });

        // Gradient Biru Presisi (CPU)
        const gradientCpu = ctx.createLinearGradient(0, 0, 0, 300);
        gradientCpu.addColorStop(0, 'rgba(37, 99, 235, 0.95)');
        gradientCpu.addColorStop(0.7, 'rgba(59, 130, 246, 0.6)');
        gradientCpu.addColorStop(1, 'rgba(59, 130, 246, 0.05)');

        // Gradient Abu-Abu Soft (RAM)
        const gradientRam = ctx.createLinearGradient(0, 0, 0, 300);
        gradientRam.addColorStop(0, 'rgba(156, 163, 175, 0.7)');
        gradientRam.addColorStop(1, 'rgba(229, 231, 235, 0.1)');

        if (monitoringTrendChart) {
            monitoringTrendChart.data.labels = labels;
            monitoringTrendChart.data.datasets[0].data = cpuData;
            monitoringTrendChart.data.datasets[1].data = ramData;
            monitoringTrendChart.update();
            return;
        }

        monitoringTrendChart = new Chart(canvas, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'CPU (%)',
                        data: cpuData,
                        borderColor: '#2563eb',
                        backgroundColor: gradientCpu,
                        borderWidth: 2,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#2563eb',
                        pointHoverBorderColor: '#ffffff',
                        pointHoverBorderWidth: 2,
                        tension: 0.45,
                        fill: true,
                        spanGaps: true
                    },
                    {
                        label: 'RAM (%)',
                        data: ramData,
                        borderColor: '#9ca3af',
                        backgroundColor: gradientRam,
                        borderWidth: 2,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#9ca3af',
                        pointHoverBorderColor: '#ffffff',
                        pointHoverBorderWidth: 2,
                        tension: 0.45,
                        fill: true,
                        spanGaps: true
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
                        display: false,
                        beginAtZero: true,
                        max: 100,
                        grid: { display: false }
                    },
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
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

    function loadMonitoringTrend() {
        const url = `${baseUrl}/ajax/monitoring?action=trend`;
        fetchJson(url)
            .then(renderTrend)
            .catch((error) => {
                console.error('Gagal memuat tren monitoring:', error.message);
            });
    }

    function loadDeviceList() {
        const select = document.getElementById('historyDeviceId');
        if (!select) {
            return;
        }

        const url = `${baseUrl}/ajax/monitoring?action=device_list`;
        fetchJson(url)
            .then((rows) => {
                if (!Array.isArray(rows) || rows.length === 0) {
                    select.innerHTML = '<option value="">Tidak ada device tersedia</option>';
                    return;
                }

                select.innerHTML = rows.map((row) => `<option value="${escapeHtml(row.id)}">${escapeHtml(row.hostname)} (${escapeHtml(row.status)})</option>`).join('');
                select.selectedIndex = 0;
                loadHistoryData();
            })
            .catch((error) => {
                console.error('Gagal memuat daftar device history:', error.message);
            });
    }

    function renderHistoryTable(rows) {
        const tbody = document.querySelector('#historyTable tbody');
        if (!tbody) {
            return;
        }

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data history untuk rentang ini.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map((row) => `<tr>
                <td>${escapeHtml(row.recorded_at)}</td>
                <td>${formatNumber(row.cpu_usage, '%')}</td>
                <td>${formatNumber(row.ram_usage, '%')}</td>
                <td>${formatNumber(row.disk_usage, '%')}</td>
                <td>${formatNumber(row.network_upload_kbps, ' kbps')}</td>
                <td>${formatNumber(row.network_download_kbps, ' kbps')}</td>
                <td>${formatNumber(row.internet_speed_mbps, ' Mbps')}</td>
                <td>${formatNumber(row.temperature_c, '°C')}</td>
                <td>${formatNumber(row.uptime_seconds, 's')}</td>
            </tr>`).join('');
    }

    function loadHistoryData() {
        const deviceSelect = document.getElementById('historyDeviceId');
        const fromInput = document.getElementById('historyFrom');
        const toInput = document.getElementById('historyTo');

        if (!deviceSelect || !fromInput || !toInput) {
            return;
        }

        const deviceId = Number(deviceSelect.value);
        if (deviceId <= 0) {
            return;
        }

        const url = `${baseUrl}/ajax/monitoring?action=history&device_id=${deviceId}` +
            `&from=${encodeURIComponent(fromInput.value)}&to=${encodeURIComponent(toInput.value)}`;

        fetchJson(url)
            .then(renderHistoryTable)
            .catch((error) => {
                console.error('Gagal memuat history monitoring:', error.message);
            });
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function initRealtimePage() {
        const cardsContainer = document.getElementById('monitoringCards');
        if (!cardsContainer) {
            return;
        }

        loadMonitoringTable();

        const refreshButton = document.getElementById('refreshMonitoringBtn');
        if (refreshButton) {
            refreshButton.addEventListener('click', function () {
                loadMonitoringTable();
            });
        }

        cardsContainer.addEventListener('click', function (event) {
            const button = event.target.closest('.btn-device-detail');
            if (!button) {
                return;
            }
            const deviceId = button.getAttribute('data-id');
            const hostname = button.getAttribute('data-hostname') || 'Device';
            const ipAddress = button.getAttribute('data-ip') || '-';
            const status = button.getAttribute('data-status') || '-';
            const cpu = button.getAttribute('data-cpu') || '-';
            const ram = button.getAttribute('data-ram') || '-';
            const battery = button.getAttribute('data-battery') || '-';
            if (!deviceId) {
                return;
            }

            fetchScreenshot(deviceId)
                .then((data) => showScreenshotModal(data, hostname, { hostname, ipAddress, status, cpu, ram, battery }))
                .catch((error) => {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                });
        });

        setInterval(function () {
            loadMonitoringTable();
        }, 15000);
    }

    function initHistoryPage() {
        const historyTable = document.getElementById('historyTable');
        if (!historyTable) {
            return;
        }

        const fromInput = document.getElementById('historyFrom');
        const toInput = document.getElementById('historyTo');
        const deviceSelect = document.getElementById('historyDeviceId');

        function toLocalDateTimeInputValue(date) {
            const pad = (n) => String(n).padStart(2, '0');
            return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
        }

        if (fromInput && toInput) {
            const now = new Date();
            const yesterday = new Date(now.getTime() - 24 * 60 * 60 * 1000);
            fromInput.value = toLocalDateTimeInputValue(yesterday);
            toInput.value = toLocalDateTimeInputValue(now);
        }

        if (deviceSelect) {
            deviceSelect.addEventListener('change', loadHistoryData);
        }
        if (fromInput) {
            fromInput.addEventListener('change', loadHistoryData);
        }
        if (toInput) {
            toInput.addEventListener('change', loadHistoryData);
        }

        const refreshHistoryBtn = document.getElementById('refreshHistoryBtn');
        if (refreshHistoryBtn) {
            refreshHistoryBtn.addEventListener('click', loadHistoryData);
        }

        loadDeviceList();
    }

    document.addEventListener('DOMContentLoaded', function () {
        initRealtimePage();
        initHistoryPage();
    });
})();