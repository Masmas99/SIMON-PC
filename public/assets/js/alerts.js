/**
 * assets/js/alerts.js
 * Mengelola tampilan daftar alert aktif dan aksi resolve.
 */

(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';

    function fetchJson(url, options = {}) {
        const defaultHeaders = { 'X-Requested-With': 'XMLHttpRequest' };
        const customHeaders = options.headers || {};

        return fetch(url, {
            ...options,
            headers: {
                ...defaultHeaders,
                ...customHeaders,
            },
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
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderAlerts(rows) {
        const tbody = document.querySelector('#alertsTable tbody');
        if (!tbody) return;

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada alert aktif.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map((row) => {
            return `<tr>
                <td>${escapeHtml(row.hostname)}</td>
                <td>${escapeHtml(row.alert_type)}</td>
                <td>${escapeHtml(row.message)}</td>
                <td>${renderSeverityBadge(row.severity)}</td>
                <td>${escapeHtml(row.created_at)}</td>
                <td>${escapeHtml(row.resolved_at || '-')}</td>
                <td>${renderActionButton(row)}</td>
            </tr>`;
        }).join('');
    }

    function renderSeverityBadge(severity) {
        const map = {
            info: '<span class="badge bg-info text-dark">Info</span>',
            warning: '<span class="badge bg-warning text-dark">Warning</span>',
            critical: '<span class="badge bg-danger">Critical</span>',
        };
        return map[severity] || `<span class="badge bg-secondary">${escapeHtml(severity)}</span>`;
    }

    function renderActionButton(row) {
        if (row.is_resolved === true || row.is_resolved === '1' || row.is_resolved === 1) {
            return '<span class="text-muted">Selesai</span>';
        }
        const canManage = window.edmmsCurrentRole === 'super_admin' || window.edmmsCurrentRole === 'admin';
        if (!canManage) {
            return '<span class="text-muted small">Read-only</span>';
        }
        return `<button type="button" class="btn-clay-action btn-edit resolveAlertBtn" data-alert-id="${escapeHtml(row.id)}"><i class="bi bi-check2-circle"></i> Selesaikan</button>`;
    }

    function loadAlerts() {
        fetchJson(`${baseUrl}/ajax/alerts?action=list&status=active`)
            .then(renderAlerts)
            .catch((error) => {
                console.error('Gagal memuat alert:', error.message);
                const tbody = document.querySelector('#alertsTable tbody');
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">Gagal memuat alert.</td></tr>';
                }
            });
    }

    function resolveAlert(alertId) {
        return fetchJson(`${baseUrl}/ajax/alerts?action=resolve`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ alert_id: Number(alertId) }),
        });
    }

    function bindResolveButtons() {
        const table = document.getElementById('alertsTable');
        if (!table) return;

        table.addEventListener('click', function (event) {
            const button = event.target.closest('.resolveAlertBtn');
            if (!button) return;

            const alertId = button.dataset.alertId;
            if (!alertId) return;

            button.disabled = true;
            button.textContent = 'Memproses...';

            resolveAlert(alertId)
                .then(() => {
                    loadAlerts();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Alert berhasil diselesaikan',
                            showConfirmButton: false,
                            timer: 2000,
                        });
                    }
                })
                .catch((error) => {
                    console.error('Gagal menyelesaikan alert:', error.message);
                    button.disabled = false;
                    button.innerHTML = '<i class="bi bi-check2-circle"></i> Selesaikan';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                    }
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('alertsTable')) {
            return;
        }

        const refreshButton = document.getElementById('refreshAlertsBtn');
        if (refreshButton) {
            refreshButton.addEventListener('click', loadAlerts);
        }

        bindResolveButtons();
        loadAlerts();
    });
})();
