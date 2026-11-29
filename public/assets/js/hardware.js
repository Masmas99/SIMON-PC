/**
 * assets/js/hardware.js
 * Front-end logic untuk hardware inventory.
 */

(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';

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

    function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '-';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatValue(value, suffix = '') {
        if (value === null || value === undefined || value === '') {
            return '-';
        }
        return `${escapeHtml(value)}${suffix}`;
    }

    function loadDeviceList() {
        const select = document.getElementById('hardwareDeviceId');
        if (!select) {
            return;
        }

        const url = `${baseUrl}/ajax/hardware?action=device_list`;
        fetchJson(url)
            .then((devices) => {
                if (!Array.isArray(devices) || devices.length === 0) {
                    select.innerHTML = '<option value="">Tidak ada device tersedia</option>';
                    return;
                }

                select.innerHTML = devices
                    .map((device) => `<option value="${escapeHtml(device.id)}">${escapeHtml(device.hostname)} (${escapeHtml(device.status)})</option>`)
                    .join('');

                if (select.options.length > 0) {
                    select.selectedIndex = 0;
                    loadHardwareDetails();
                }
            })
            .catch((error) => {
                console.error('Gagal memuat daftar device hardware:', error.message);
            });
    }

    function renderHardwareDetail(data) {
        const container = document.getElementById('hardwareDetail');
        const info = document.getElementById('hardwareDeviceInfo');
        if (!container || !info) {
            return;
        }

        info.textContent = `Device: ${data.hostname || '-'} | Status: ${data.status || '-'} | OS: ${data.os_name || '-'} ${data.os_version || ''}`;

        if (!data.cpu_model && !data.cpu_cores && !data.ram_total_mb && !data.disk_total_gb && !data.gpu_model && !data.motherboard && !data.bios_version) {
            container.innerHTML = '<div class="text-muted">Tidak ada snapshot hardware untuk device ini.</div>';
            return;
        }

        const fields = [
            { label: 'CPU Model', value: data.cpu_model },
            { label: 'CPU Cores', value: data.cpu_cores },
            { label: 'CPU Threads', value: data.cpu_threads },
            { label: 'RAM Total (MB)', value: data.ram_total_mb },
            { label: 'Disk Total (GB)', value: data.disk_total_gb },
            { label: 'GPU', value: data.gpu_model },
            { label: 'Motherboard', value: data.motherboard },
            { label: 'BIOS Version', value: data.bios_version },
            { label: 'Monitor Info', value: data.monitor_info },
            { label: 'Printer Info', value: data.printer_info },
            { label: 'IP Address', value: data.ip_address },
            { label: 'Public IP', value: data.public_ip },
            { label: 'MAC Address', value: data.mac_address },
            { label: 'Agent Version', value: data.agent_version },
            { label: 'Snapshot Updated', value: data.updated_at },
        ];

        container.innerHTML = fields
            .map((field) => `
                <div class="col-12 col-md-6 mb-3">
                    <div class="fw-semibold">${escapeHtml(field.label)}</div>
                    <div class="text-muted">${formatValue(field.value)}</div>
                </div>
            `)
            .join('');
    }

    function loadHardwareDetails() {
        const select = document.getElementById('hardwareDeviceId');
        if (!select || !select.value) {
            return;
        }

        const url = `${baseUrl}/ajax/hardware?action=detail&device_id=${encodeURIComponent(select.value)}`;
        fetchJson(url)
            .then((data) => renderHardwareDetail(data))
            .catch((error) => {
                console.error('Gagal memuat detail hardware:', error.message);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById('hardwareDeviceId');
        if (!select) {
            return;
        }

        select.addEventListener('change', loadHardwareDetails);
        loadDeviceList();
    });
})();
