/**
 * assets/js/software.js
 * Front-end logic untuk software inventory.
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

    function formatValue(value) {
        if (value === null || value === undefined || value === '') {
            return '-';
        }
        return escapeHtml(value);
    }

    function loadDeviceList() {
        const select = document.getElementById('softwareDeviceId');
        if (!select) {
            return;
        }

        const url = `${baseUrl}/ajax/software?action=device_list`;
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
                    loadSoftwareList();
                }
            })
            .catch((error) => {
                console.error('Gagal memuat daftar device software:', error.message);
            });
    }

    function renderSoftwareTable(rows) {
        const tbody = document.querySelector('#softwareTable tbody');
        if (!tbody) {
            return;
        }

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada software tercatat.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map((row) => `
            <tr>
                <td>${escapeHtml(row.name)}</td>
                <td>${formatValue(row.version)}</td>
                <td>${formatValue(row.publisher)}</td>
                <td>${formatValue(row.install_date)}</td>
                <td>${formatValue(row.created_at)}</td>
            </tr>
        `).join('');
    }

    function loadSoftwareList() {
        const select = document.getElementById('softwareDeviceId');
        if (!select || !select.value) {
            return;
        }

        const url = `${baseUrl}/ajax/software?action=list&device_id=${encodeURIComponent(select.value)}`;
        fetchJson(url)
            .then((data) => renderSoftwareTable(data))
            .catch((error) => {
                console.error('Gagal memuat daftar software:', error.message);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const select = document.getElementById('softwareDeviceId');
        if (!select) {
            return;
        }

        select.addEventListener('change', loadSoftwareList);
        loadDeviceList();
    });
})();
