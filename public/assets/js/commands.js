/**
 * assets/js/commands.js
 * Controller halaman manajemen perintah remote.
 */

(function () {
    'use strict';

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

    function renderCommands(rows, page, pageSize) {
        const tbody = document.querySelector('#commandsTable tbody');
        const pageInfo = document.getElementById('commandsPageInfo');
        const prevBtn = document.getElementById('commandsPrevBtn');
        const nextBtn = document.getElementById('commandsNextBtn');
        if (!tbody || !pageInfo || !prevBtn || !nextBtn) return;

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Belum ada perintah.</td></tr>';
            pageInfo.textContent = 'Tidak ada perintah.';
            prevBtn.disabled = true;
            nextBtn.disabled = true;
            updateCancelAllButton(0);
            return;
        }

        const pendingCount = rows.filter((r) => String(r.status).toLowerCase() === 'pending').length;
        updateCancelAllButton(pendingCount);

        const startIndex = page * pageSize;
        const endIndex = Math.min(startIndex + pageSize, rows.length);
        const pageRows = rows.slice(startIndex, endIndex);

        tbody.innerHTML = pageRows.map((row) => {
            const st = String(row.status || '').toLowerCase();
            const canCancel = st === 'pending' || st === 'sent';
            const actionHtml = canCancel
                ? `<button type="button" class="btn btn-sm btn-outline-danger btn-cancel-command" data-id="${escapeHtml(row.id)}" data-hostname="${escapeHtml(row.hostname)}" data-type="${escapeHtml(row.command_type)}" title="Batalkan perintah ini"><i class="bi bi-x-circle"></i> Batal</button>`
                : '<span class="text-muted small">-</span>';

            return `<tr>
                <td class="text-nowrap">${escapeHtml(row.hostname)}</td>
                <td class="text-nowrap">${escapeHtml(row.command_type)}</td>
                <td>${renderTruncatedCell(row.payload, 'Detail Payload')}</td>
                <td class="text-nowrap">${renderStatusBadge(row.status)}</td>
                <td>${renderTruncatedCell(row.result_message, 'Detail Hasil')}</td>
                <td class="text-nowrap">${escapeHtml(row.user_name || '-')}</td>
                <td class="text-nowrap">${escapeHtml(row.created_at)}</td>
                <td class="text-nowrap">${escapeHtml(row.executed_at || row.sent_at || '-')}</td>
                <td class="text-nowrap">${actionHtml}</td>
            </tr>`;
        }).join('');

        const totalPages = Math.ceil(rows.length / pageSize);
        pageInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${rows.length} perintah (Halaman ${page + 1} dari ${totalPages})`;
        prevBtn.disabled = page === 0;
        nextBtn.disabled = page >= totalPages - 1;
    }

    function renderTruncatedCell(value, modalTitle) {
        const text = String(value ?? '').trim();
        if (!text) {
            return '-';
        }

        const isLong = text.length > 28;
        const preview = isLong ? `${text.slice(0, 28)}…` : text;
        if (!isLong) {
            return `<span class="text-nowrap">${escapeHtml(preview)}</span>`;
        }

        return `
            <div class="d-inline-flex align-items-center gap-1" style="max-width: 190px;">
                <span class="text-truncate" style="max-width: 135px;" title="${escapeHtml(text)}">${escapeHtml(preview)}</span>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold btn-view-cmd-text"
                    data-title="${escapeHtml(modalTitle)}" data-text="${escapeHtml(text)}">Lihat</button>
            </div>
        `;
    }

    function updateCancelAllButton(pendingCount) {
        const btn = document.getElementById('cancelAllPendingBtn');
        if (!btn) return;
        if (pendingCount > 0) {
            btn.classList.remove('d-none');
            btn.innerHTML = `<i class="bi bi-x-octagon"></i> Batalkan Semua Pending (${pendingCount})`;
        } else {
            btn.classList.add('d-none');
        }
    }

    function renderStatusBadge(status) {
        const statusMap = {
            pending: '<span class="badge bg-secondary">Pending</span>',
            sent: '<span class="badge bg-info">Sent</span>',
            executed: '<span class="badge bg-success">Executed</span>',
            failed: '<span class="badge bg-danger">Failed</span>',
            cancelled: '<span class="badge bg-warning text-dark">Cancelled</span>',
        };

        return statusMap[status] || escapeHtml(status);
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    const commandsState = {
        rows: [],
        currentPage: 0,
        pageSize: 8,
    };

    function loadCommands() {
        fetchJson(window.edmmsBaseUrl + '/ajax/commands?action=list')
            .then((rows) => {
                commandsState.rows = Array.isArray(rows) ? rows : [];
                commandsState.currentPage = 0;
                renderCommands(commandsState.rows, commandsState.currentPage, commandsState.pageSize);
            })
            .catch((error) => {
                console.error('Gagal memuat perintah:', error.message);
            });
    }

    function loadDeviceOptions() {
        const select = document.getElementById('commandDeviceId');
        if (!select) return;

        fetchJson(window.edmmsBaseUrl + '/ajax/monitoring?action=device_list')
            .then((rows) => {
                if (!Array.isArray(rows) || rows.length === 0) {
                    select.innerHTML = '<option value="">Tidak ada device tersedia</option>';
                    return;
                }

                const onlineCount = rows.filter((r) => String(r.status).toLowerCase() === 'online').length;
                const bulkOptions = [
                    `<option value="all">Semua Device (${rows.length} device)</option>`,
                    `<option value="all_online">Semua Device Online (${onlineCount} online)</option>`,
                ].join('');

                select.innerHTML = bulkOptions + rows.map((row) => {
                    return `<option value="${escapeHtml(row.id)}">${escapeHtml(row.hostname)} (${escapeHtml(row.status)})</option>`;
                }).join('');
            })
            .catch((error) => {
                console.error('Gagal memuat daftar device:', error.message);
                select.innerHTML = '<option value="">Gagal memuat device</option>';
            });
    }

    function updatePayloadFieldState() {
        const commandType = document.getElementById('commandType');
        const payloadField = document.getElementById('commandPayload');
        const payloadLabel = document.querySelector('label[for="commandPayload"]');
        const payloadHelp = document.getElementById('commandPayloadHelp');

        if (!commandType || !payloadField || !payloadLabel || !payloadHelp) {
            return;
        }

        if (commandType.value === 'message') {
            payloadLabel.textContent = 'Payload (wajib untuk Popup Message)';
            payloadField.placeholder = 'Tuliskan pesan yang akan ditampilkan pada device sebagai popup.';
            payloadField.required = true;
            payloadHelp.textContent = 'Pesan akan muncul sebagai popup pada device target.';
            payloadHelp.classList.remove('text-muted');
            payloadHelp.classList.add('text-info');
        } else {
            payloadLabel.textContent = 'Payload (opsional)';
            payloadField.placeholder = 'Isi payload bila diperlukan (opsional).';
            payloadField.required = false;
            payloadHelp.textContent = 'Kosongkan jika perintah tidak membutuhkan teks tambahan.';
            payloadHelp.classList.remove('text-info');
            payloadHelp.classList.add('text-muted');
        }
    }

    function initCreateCommandForm() {
        const form = document.getElementById('createCommandForm');
        if (!form) return;

        const commandTypeSelect = document.getElementById('commandType');
        if (commandTypeSelect) {
            commandTypeSelect.addEventListener('change', updatePayloadFieldState);
        }
        updatePayloadFieldState();

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const deviceSelect = document.getElementById('commandDeviceId');
            const deviceId = deviceSelect.value;
            const deviceLabel = deviceSelect.options[deviceSelect.selectedIndex]?.text || 'device';
            const commandType = document.getElementById('commandType').value;
            const payload = document.getElementById('commandPayload').value;

            if (!deviceId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Silakan pilih device terlebih dahulu.',
                });
                return;
            }

            const normalizedPayload = payload.trim();
            if (commandType === 'message' && !normalizedPayload) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Perhatian',
                    text: 'Payload wajib diisi untuk perintah popup message.',
                });
                return;
            }

            Swal.fire({
                title: 'Konfirmasi Pengiriman Perintah',
                html: `Yakin ingin mengirim perintah <strong>${escapeHtml(commandType)}</strong> ke <strong>${escapeHtml(deviceLabel)}</strong>?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Kirim',
                cancelButtonText: 'Tidak',
                reverseButtons: true,
                allowOutsideClick: false,
                focusCancel: true,
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                const targetDeviceId = (deviceId === 'all' || deviceId === 'all_online') ? deviceId : Number(deviceId);

                fetchJson(window.edmmsBaseUrl + '/ajax/commands?action=create', {
                    method: 'POST',
                    body: JSON.stringify({ device_id: targetDeviceId, command_type: commandType, payload }),
                    headers: { 'Content-Type': 'application/json' },
                })
                    .then((resData) => {
                        loadCommands();
                        form.reset();
                        const deviceEl = document.getElementById('commandDevice');
                        if (deviceEl) {
                            deviceEl.value = '';
                            if (typeof window.jQuery !== 'undefined' && window.jQuery(deviceEl).hasClass('select2-hidden-accessible')) {
                                window.jQuery(deviceEl).val('').trigger('change');
                            }
                        }
                        const countMsg = resData && resData.count
                            ? `Perintah berhasil dikirim ke ${resData.count} device.`
                            : 'Perintah berhasil dikirim ke device.';
                        Swal.fire({
                            icon: 'success',
                            title: 'Terkirim',
                            text: countMsg,
                        });
                    })
                    .catch((error) => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: error.message,
                        });
                        console.error('Gagal membuat perintah:', error.message);
                    });
            });
        });
    }

    function initCommandsPagination() {
        const prevBtn = document.getElementById('commandsPrevBtn');
        const nextBtn = document.getElementById('commandsNextBtn');

        if (!prevBtn || !nextBtn) {
            return;
        }

        prevBtn.addEventListener('click', () => {
            if (commandsState.currentPage > 0) {
                commandsState.currentPage -= 1;
                renderCommands(commandsState.rows, commandsState.currentPage, commandsState.pageSize);
            }
        });

        nextBtn.addEventListener('click', () => {
            const totalPages = Math.ceil(commandsState.rows.length / commandsState.pageSize);
            if (commandsState.currentPage < totalPages - 1) {
                commandsState.currentPage += 1;
                renderCommands(commandsState.rows, commandsState.currentPage, commandsState.pageSize);
            }
        });
    }

    function initCancelCommandActions() {
        const tbody = document.querySelector('#commandsTable tbody');
        if (tbody) {
            tbody.addEventListener('click', function (event) {
                const viewBtn = event.target.closest('.btn-view-cmd-text');
                if (viewBtn) {
                    const title = viewBtn.getAttribute('data-title') || 'Detail';
                    const text = viewBtn.getAttribute('data-text') || '-';
                    Swal.fire({
                        title: title,
                        html: `<div class="text-start bg-light p-3 rounded" style="max-height: 300px; overflow-y: auto; white-space: pre-wrap; word-break: break-word; overflow-wrap: anywhere; font-size: 0.9rem;">${escapeHtml(text)}</div>`,
                        confirmButtonText: 'Tutup',
                    });
                    return;
                }

                const btn = event.target.closest('.btn-cancel-command');
                if (!btn) return;

                const commandId = Number(btn.getAttribute('data-id'));
                const hostname = btn.getAttribute('data-hostname') || 'device';
                const type = btn.getAttribute('data-type') || 'perintah';
                if (!commandId) return;

                Swal.fire({
                    title: 'Batalkan Perintah?',
                    html: `Perintah <strong>${escapeHtml(type)}</strong> untuk <strong>${escapeHtml(hostname)}</strong> akan dibatalkan dan tidak dieksekusi oleh agent.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan',
                    cancelButtonText: 'Tidak',
                    confirmButtonColor: '#dc2626',
                    reverseButtons: true,
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    btn.disabled = true;
                    fetchJson(window.edmmsBaseUrl + '/ajax/commands?action=cancel', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ command_id: commandId }),
                    })
                        .then(() => {
                            loadCommands();
                            Swal.fire({
                                icon: 'success',
                                title: 'Dibatalkan',
                                text: 'Perintah berhasil dibatalkan.',
                                timer: 1600,
                                showConfirmButton: false,
                            });
                        })
                        .catch((err) => {
                            btn.disabled = false;
                            Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                        });
                });
            });
        }

        const cancelAllBtn = document.getElementById('cancelAllPendingBtn');
        if (cancelAllBtn) {
            cancelAllBtn.addEventListener('click', function () {
                Swal.fire({
                    title: 'Batalkan Semua Perintah Pending?',
                    text: 'Seluruh perintah yang masih menunggu (Pending) akan dibatalkan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Batalkan Semua',
                    cancelButtonText: 'Tidak',
                    confirmButtonColor: '#dc2626',
                    reverseButtons: true,
                }).then((res) => {
                    if (!res.isConfirmed) return;

                    cancelAllBtn.disabled = true;
                    fetchJson(window.edmmsBaseUrl + '/ajax/commands?action=cancel_all_pending', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({}),
                    })
                        .then((data) => {
                            loadCommands();
                            Swal.fire({
                                icon: 'success',
                                title: 'Dibatalkan',
                                text: `${data?.count ?? 0} perintah pending berhasil dibatalkan.`,
                                timer: 1800,
                                showConfirmButton: false,
                            });
                        })
                        .catch((err) => {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                        })
                        .finally(() => {
                            cancelAllBtn.disabled = false;
                        });
                });
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('commandsTable')) {
            return;
        }

        loadCommands();
        loadDeviceOptions();
        initCreateCommandForm();
        initCommandsPagination();
        initCancelCommandActions();
        setInterval(loadCommands, 5000);
    });
})();
