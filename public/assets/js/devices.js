/**
 * assets/js/devices.js
 * Front-end logic untuk halaman Devices CRUD.
 */

(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';
    let devicesTable = null;
    let devicesTableBody = null;
    let addDeviceButton = null;
    let deviceForm = null;
    let deviceFormModal = null;
    let deviceDetailModal = null;
    let deviceModalTitle = null;
    let employeeSelect = null;
    let statusFilter = null;
    let employeeFilter = null;
    let searchInput = null;
    let autoRefreshTimer = null;
    let deviceLastUpdatedLabel = null;

    function getCsrfTokenValue() {
        const tokenField = document.querySelector('input[name="csrf_token"]');
        return tokenField?.value || '';
    }

    function updateLastUpdatedLabel() {
        if (!deviceLastUpdatedLabel) {
            return;
        }
        const now = new Date();
        deviceLastUpdatedLabel.innerHTML = `<i class="bi bi-clock-history"></i> Terakhir diperbarui: ${now.toLocaleTimeString()}`;
    }

    function startAutoRefresh() {
        if (autoRefreshTimer) {
            clearInterval(autoRefreshTimer);
        }
        autoRefreshTimer = setInterval(() => {
            if (!document.hidden) {
                loadDevices();
            }
        }, 5000);
    }

    async function fetchJson(url, options = {}) {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            ...options,
        });

        const text = await response.text();
        let json = null;

        try {
            json = text ? JSON.parse(text) : null;
        } catch (parseError) {
            throw new Error(`Server response tidak valid: ${text}`);
        }

        if (!response.ok || (json && json.success === false)) {
            const message = json?.message || json?.data || `HTTP ${response.status}`;
            throw new Error(message || 'Terjadi kesalahan server.');
        }

        return json?.data;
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

    function renderStatusBadge(status) {
        return status === 'online'
            ? '<span class="badge bg-success">Online</span>'
            : '<span class="badge bg-secondary">Offline</span>';
    }

    function compareVersions(a, b) {
        const pa = String(a || '0').split('.').map((n) => parseInt(n, 10) || 0);
        const pb = String(b || '0').split('.').map((n) => parseInt(n, 10) || 0);
        const len = Math.max(pa.length, pb.length);
        for (let i = 0; i < len; i++) {
            if ((pa[i] || 0) !== (pb[i] || 0)) {
                return (pa[i] || 0) - (pb[i] || 0);
            }
        }
        return 0;
    }

    function renderAgentVersionBadge(version) {
        if (!version) {
            return '-';
        }
        const latest = devicesTable?.getAttribute('data-latest-agent-version') || '';
        if (latest && compareVersions(version, latest) < 0) {
            return `<span class="badge bg-warning text-dark" title="Versi terbaru server: v${escapeHtml(latest)}">v${escapeHtml(version)} &middot; Outdated</span>`;
        }
        return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">v${escapeHtml(version)}</span>`;
    }

    function renderDevices(devices) {
        if (!devicesTableBody) {
            return;
        }

        const filteredDevices = Array.isArray(devices) && statusFilter && statusFilter.value
            ? devices.filter((device) => device.status === statusFilter.value.toLowerCase())
            : devices;

        if (!Array.isArray(filteredDevices) || filteredDevices.length === 0) {
            devicesTableBody.innerHTML = '';
            return;
        }

        devicesTableBody.innerHTML = filteredDevices.map((device) => `
            <tr data-device-id="${escapeHtml(device.id)}">
                <td>${escapeHtml(device.hostname || '-')}</td>
                <td>${escapeHtml(device.ip_address || '-')}</td>
                <td>${renderStatusBadge(device.status)}</td>
                <td>${renderAgentVersionBadge(device.agent_version)}</td>
                <td>${escapeHtml(device.last_seen_at || '-')}</td>
                <td>${escapeHtml(device.employee_name || '-')}</td>
                <td>
                    <div class="device-action-group">
                        <button type="button" class="btn-clay-action btn-detail" data-id="${escapeHtml(device.id)}" title="Detail"><i class="bi bi-eye"></i> Detail</button>
                        <button type="button" class="btn-clay-action btn-edit" data-id="${escapeHtml(device.id)}" title="Edit"><i class="bi bi-pencil"></i> Edit</button>
                        <button type="button" class="btn-clay-action btn-delete" data-id="${escapeHtml(device.id)}" title="Hapus"><i class="bi bi-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    function initializeDataTable() {
        if (!devicesTable || typeof $.fn.DataTable === 'undefined') {
            return;
        }

        $(devicesTable).DataTable({
            ordering: true,
            paging: true,
            searching: true,
            lengthChange: true,
            pageLength: 10,
            destroy: true,
            language: {
                emptyTable: 'Tidak ada device terdaftar.',
            },
            columnDefs: [
                { orderable: false, targets: 6 },
            ],
        });
    }

    function destroyDataTable() {
        if (!devicesTable || typeof $.fn.DataTable === 'undefined') {
            return;
        }

        if ($.fn.DataTable.isDataTable(devicesTable)) {
            $(devicesTable).DataTable().destroy();
        }
    }

    function buildListUrl() {
        const params = new URLSearchParams();
        params.set('action', 'list');

        if (statusFilter && statusFilter.value) {
            params.set('status', statusFilter.value.trim().toLowerCase());
        }

        if (employeeFilter && employeeFilter.value) {
            params.set('employee_id', employeeFilter.value);
        }

        if (searchInput && searchInput.value.trim()) {
            params.set('search', searchInput.value.trim());
        }

        return `${baseUrl}/ajax/devices?${params.toString()}`;
    }

    function loadDevices() {
        fetchJson(buildListUrl())
            .then((devices) => {
                destroyDataTable();
                renderDevices(devices);
                initializeDataTable();
                updateLastUpdatedLabel();
            })
            .catch((error) => {
                console.error('Gagal memuat device:', error.message);
            });
    }

    function loadEmployeeOptions() {
        if (!employeeSelect && !employeeFilter) {
            return;
        }

        fetchJson(`${baseUrl}/ajax/devices?action=employees`)
            .then((employees) => {
                if (!Array.isArray(employees)) {
                    return;
                }

                const options = employees.map((employee) => `
                    <option value="${escapeHtml(employee.id)}">${escapeHtml(employee.full_name)}</option>
                `).join('');

                if (employeeSelect) {
                    employeeSelect.innerHTML = '<option value="">Tanpa Karyawan</option>' + options;
                }
                if (employeeFilter) {
                    employeeFilter.innerHTML = '<option value="">Semua Employee</option>' + options;
                }
            })
            .catch((error) => {
                console.error('Gagal memuat karyawan:', error.message);
            });
    }

    function setFormMode(isEdit) {
        document.querySelectorAll('.device-advanced-field').forEach((field) => {
            field.style.display = isEdit ? '' : 'none';
        });

        document.querySelectorAll('.device-basic-field').forEach((field) => {
            field.style.display = '';
        });

        const ipField = deviceForm?.querySelector('[name="ip_address"]');
        if (ipField) {
            ipField.required = false;
        }
    }

    function openModal(title, isEdit = false) {
        if (!deviceFormModal) {
            return;
        }
        deviceModalTitle.textContent = title;
        setFormMode(isEdit);
        const modal = bootstrap.Modal.getOrCreateInstance(deviceFormModal);
        modal.show();
    }

    function closeModal() {
        if (!deviceFormModal) {
            return;
        }

        const modalInstance = bootstrap.Modal.getInstance(deviceFormModal) || bootstrap.Modal.getOrCreateInstance(deviceFormModal);
        if (modalInstance) {
            modalInstance.hide();
        }

        document.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());
        document.body.classList.remove('modal-open');
        document.body.style.paddingRight = '';

        document.querySelectorAll('.modal.show').forEach((openModal) => {
            openModal.classList.remove('show');
            openModal.style.display = 'none';
            openModal.removeAttribute('aria-modal');
            openModal.setAttribute('aria-hidden', 'true');
        });
    }

    function fillForm(device) {
        const setField = (name, value) => {
            const el = deviceForm.querySelector(`[name="${name}"]`);
            if (el) {
                el.value = value ?? '';
            }
        };

        setField('id', device.id);
        setField('agent_uuid', device.agent_uuid);
        setField('api_token', device.api_token);
        setField('hostname', device.hostname);
        setField('mac_address', device.mac_address);
        setField('ip_address', device.ip_address);
        setField('public_ip', device.public_ip);
        setField('server_url', device.server_url);
        setField('os_name', device.os_name);
        setField('os_version', device.os_version);
        setField('os_build', device.os_build);
        setField('serial_number', device.serial_number);
        setField('agent_version', device.agent_version);
        setField('status', device.status);
        setField('employee_id', device.employee_id);
    }

    function resetForm() {
        if (!deviceForm) {
            return;
        }
        deviceForm.reset();
        deviceForm.querySelector('[name="id"]').value = '';
        const statusField = deviceForm.querySelector('[name="status"]');
        if (statusField) {
            statusField.value = 'offline';
        }
    }

    function getFormPayload() {
        const formData = new FormData(deviceForm);
        const token = getCsrfTokenValue();
        if (token) {
            formData.set('csrf_token', token);
        }

        return Object.fromEntries(formData.entries());
    }

    function handleFormSubmit(event) {
        event.preventDefault();

        const payload = getFormPayload();
        const action = payload.id ? 'update' : 'create';

        fetchJson(`${baseUrl}/ajax/devices?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        })
            .then((result) => {
                closeModal();
                loadDevices();

                if (!payload.id && result?.device_id) {
                    fetchDeviceDetail(result.device_id)
                        .then((device) => {
                            const command = formatConnectCommand(device);
                            if (command) {
                                showConnectCommand(command);
                            }
                        })
                        .catch((error) => {
                            console.error('Gagal mengambil detail device:', error.message);
                        });
                }

                setTimeout(() => {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Device berhasil disimpan.' });
                }, 300);
            })
            .catch((error) => {
                Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
            });
    }

    function deleteDevice(deviceId) {
        const csrfToken = getCsrfTokenValue();

        fetchJson(`${baseUrl}/ajax/devices?action=delete`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: deviceId, csrf_token: csrfToken }),
        })
            .then(() => {
                loadDevices();
                Swal.fire({ icon: 'success', title: 'Terhapus', text: 'Device berhasil dihapus.' });
            })
            .catch((error) => {
                Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
            });
    }

    function formatConnectCommand(device) {
        const rawUrl = (device.server_url || window.edmmsServerUrl || window.edmmsBaseUrl || '').trim();
        const serverUrl = rawUrl.replace(/\/+$/, '').replace(/\/agent$/i, '');

        if (!serverUrl || !device.agent_uuid || !device.api_token) {
            return null;
        }

        const runUrl = `${serverUrl}/agent/run.ps1?uuid=${encodeURIComponent(device.agent_uuid)}&token=${encodeURIComponent(device.api_token)}`;
        const commandLine = `powershell -NoProfile -ExecutionPolicy Bypass -Command "irm '${runUrl}' | iex"`;

        return {
            command: commandLine,
            deviceIp: device.ip_address || null,
            serverUrl,
        };
    }

    function showConnectCommand(payload) {
        if (!payload || !payload.command) {
            return;
        }

        const deviceIpHtml = payload.deviceIp
            ? `<div><strong>IP Komputer:</strong> ${escapeHtml(payload.deviceIp)}</div>`
            : '';

        Swal.fire({
            icon: 'info',
            title: 'Perintah Koneksi Agent',
            html: `
                <div class="text-start">
                    ${deviceIpHtml}
                    <div><strong>Server URL:</strong> ${escapeHtml(payload.serverUrl)}</div>
                    <p class="mb-2 mt-2">Salin dan jalankan perintah ini di <strong>CMD</strong> atau <strong>PowerShell</strong> komputer target:</p>
                    <pre class="bg-light p-3 rounded text-break" style="white-space: pre-wrap; word-break: break-word;">${escapeHtml(payload.command)}</pre>
                </div>
            `,
            confirmButtonText: 'Salin ke clipboard',
            showCloseButton: true,
            willOpen: () => {
                const content = Swal.getHtmlContainer();
                if (content) {
                    content.querySelector('pre')?.setAttribute('title', 'Tekan untuk menyalin');
                }
            },
        }).then((result) => {
            if (result.isConfirmed && navigator.clipboard) {
                navigator.clipboard.writeText(payload.command).catch(() => {
                    console.warn('Clipboard write failed.');
                });
            }
        });
    }

    function showDeviceDetail(device) {
        const container = document.getElementById('deviceDetailContent');
        if (!container) {
            return;
        }

        const connectCommand = formatConnectCommand(device);
        const fields = [
            { label: 'Hostname', value: device.hostname },
            { label: 'Agent UUID', value: device.agent_uuid },
            { label: 'API Token', value: device.api_token },
            { label: 'Agent Version', value: device.agent_version },
            { label: 'Status', value: device.status },
            { label: 'Last Seen', value: device.last_seen_at },
            { label: 'IP Address', value: device.ip_address },
            { label: 'MAC Address', value: device.mac_address },
            { label: 'OS Name', value: device.os_name },
            { label: 'OS Version', value: device.os_version },
            { label: 'Employee', value: device.employee_name || 'Tanpa Karyawan' },
            { label: 'Registered At', value: device.registered_at },
        ];

        container.innerHTML = fields.map((field) => `
            <div class="col-md-6">
                <div class="fw-semibold">${escapeHtml(field.label)}</div>
                <div class="text-muted">${escapeHtml(field.value)}</div>
            </div>
        `).join('');

        if (connectCommand) {
            container.innerHTML += `
                <div class="col-12 mt-3">
                    <div class="fw-semibold mb-1">Perintah Koneksi (Bisa di CMD &amp; PowerShell)</div>
                    <pre class="bg-light p-3 rounded text-break mb-0" style="white-space: pre-wrap; word-break: break-word;">${escapeHtml(connectCommand.command)}</pre>
                </div>
            `;
        }

        const modal = bootstrap.Modal.getOrCreateInstance(deviceDetailModal);
        modal.show();
    }

    function fetchDeviceDetail(deviceId) {
        return fetchJson(`${baseUrl}/ajax/devices?action=detail&device_id=${encodeURIComponent(deviceId)}`);
    }

    function bindTableEvents() {
        if (!devicesTableBody) {
            return;
        }

        devicesTableBody.addEventListener('click', (event) => {
            const detailButton = event.target.closest('.btn-detail');
            const editButton = event.target.closest('.btn-edit');
            const deleteButton = event.target.closest('.btn-delete');

            if (detailButton) {
                const deviceId = detailButton.getAttribute('data-id');
                fetchDeviceDetail(deviceId)
                    .then(showDeviceDetail)
                    .catch((error) => {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                    });
            }

            if (editButton) {
                const deviceId = editButton.getAttribute('data-id');
                fetchDeviceDetail(deviceId)
                    .then((device) => {
                        fillForm(device);
                        openModal('Edit Device', true);
                    })
                    .catch((error) => {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                    });
            }

            if (deleteButton) {
                const deviceId = deleteButton.getAttribute('data-id');
                Swal.fire({
                    title: 'Hapus device?',
                    text: 'Device akan dinonaktifkan dan tidak dapat dikembalikan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                }).then((result) => {
                    if (result.isConfirmed) {
                        deleteDevice(deviceId);
                    }
                });
            }
        });
    }

    function initPage() {
        devicesTable = document.getElementById('devicesTable');
        devicesTableBody = document.querySelector('#devicesTable tbody');
        addDeviceButton = document.getElementById('addDeviceButton');
        deviceForm = document.getElementById('deviceForm');
        deviceFormModal = document.getElementById('deviceFormModal');
        deviceDetailModal = document.getElementById('deviceDetailModal');
        deviceModalTitle = document.getElementById('deviceModalTitle');
        employeeSelect = document.getElementById('deviceEmployeeId');
        statusFilter = document.getElementById('deviceStatusFilter');
        employeeFilter = document.getElementById('deviceEmployeeFilter');
        searchInput = document.getElementById('deviceSearchInput');
        deviceLastUpdatedLabel = document.getElementById('deviceLastUpdatedLabel');

        if (!devicesTable) {
            return;
        }

        if (addDeviceButton) {
            addDeviceButton.addEventListener('click', () => {
                resetForm();
                openModal('Tambah Device', false);
            });
        }

        if (deviceFormModal) {
            deviceFormModal.addEventListener('hidden.bs.modal', () => {
                if (!document.querySelector('.modal.show')) {
                    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.paddingRight = '';
                }
            });
        }

        if (deviceForm) {
            deviceForm.addEventListener('submit', handleFormSubmit);
        }

        if (statusFilter) {
            statusFilter.addEventListener('change', loadDevices);
        }

        if (employeeFilter) {
            employeeFilter.addEventListener('change', loadDevices);
        }

        if (searchInput) {
            let typingTimer = null;
            searchInput.addEventListener('input', () => {
                clearTimeout(typingTimer);
                typingTimer = setTimeout(loadDevices, 300);
            });
        }

        const refreshButton = document.getElementById('deviceRefreshButton');
        if (refreshButton) {
            refreshButton.addEventListener('click', loadDevices);
        }

        const updateAllBtn = document.getElementById('updateAllAgentsButton');
        if (updateAllBtn) {
            updateAllBtn.addEventListener('click', async () => {
                const latest = devicesTable?.getAttribute('data-latest-agent-version') || '';
                const confirm = await Swal.fire({
                    icon: 'question',
                    title: 'Update Semua Agent Online?',
                    text: `Semua PC yang sedang Online akan otomatis mengunduh agent v${latest} dan restart diam-diam di background.`,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Update Sekarang',
                    cancelButtonText: 'Batal',
                });
                if (!confirm.isConfirmed) return;

                updateAllBtn.disabled = true;
                try {
                    const res = await fetch(`${baseUrl}/ajax/commands?action=create`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': getCsrfTokenValue(),
                        },
                        body: JSON.stringify({
                            device_id: 'all_online',
                            command_type: 'update_agent',
                            payload: latest,
                        }),
                    });
                    const json = await res.json();
                    if (!res.ok || json.success === false) {
                        throw new Error(json.message || 'Gagal mengirim perintah update.');
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Perintah Update Terkirim',
                        text: json.message || 'Semua agent online akan segera memperbarui diri secara otomatis.',
                    });
                } catch (err) {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                } finally {
                    updateAllBtn.disabled = false;
                }
            });
        }

        bindTableEvents();
        loadEmployeeOptions();
        loadDevices();
        startAutoRefresh();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPage);
    } else {
        initPage();
    }
})();
