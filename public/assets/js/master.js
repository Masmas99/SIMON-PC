(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';
    const currentRole = window.edmmsCurrentRole || '';

    function getCsrfTokenValue() {
        const field = document.querySelector('input[name="csrf_token"]');
        return field?.value || '';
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
        } catch (error) {
            throw new Error('Respons server tidak valid.');
        }
        if (!response.ok || (json && json.success === false)) {
            throw new Error(json?.message || 'Terjadi kesalahan.');
        }
        return json?.data;
    }

    function escapeHtml(value) {
        return String(value ?? '-')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function initSection(section, config) {
        const tableBody = document.querySelector(config.tableBodySelector);
        const form = document.querySelector(config.formSelector);
        const modalEl = document.querySelector(config.modalSelector);
        const modalTitle = document.querySelector(config.modalTitleSelector);
        const modal = modalEl ? new bootstrap.Modal(modalEl) : null;

        if (tableBody) {
            loadItems(section, tableBody, config);
        }

        if (form) {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                const payload = Object.fromEntries(new FormData(form).entries());
                const action = payload.id ? config.updateAction : config.createAction;
                fetchJson(`${baseUrl}/ajax/master?action=${action}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ...payload, csrf_token: getCsrfTokenValue() }),
                })
                    .then(() => {
                        modal?.hide();
                        loadItems(section, tableBody, config);
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: `${config.title} berhasil disimpan.` });
                    })
                    .catch((error) => {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                    });
            });
        }

        document.querySelectorAll(config.openButtonSelector).forEach((button) => {
            button.addEventListener('click', () => {
                form?.reset();
                form?.querySelector('[name="id"]')?.removeAttribute('value');
                form?.querySelector('[name="id"]')?.setAttribute('value', '');
                modalTitle && (modalTitle.textContent = `Tambah ${config.title}`);
                modal?.show();
            });
        });

        document.addEventListener('click', (event) => {
            const editButton = event.target.closest(config.editButtonSelector);
            if (editButton) {
                const item = JSON.parse(editButton.dataset.item || '{}');
                fillForm(form, item, config);
                modalTitle && (modalTitle.textContent = `Edit ${config.title}`);
                modal?.show();
            }

            const deleteButton = event.target.closest(config.deleteButtonSelector);
            if (deleteButton) {
                const itemId = deleteButton.dataset.id;
                Swal.fire({
                    title: 'Hapus data?',
                    text: 'Tindakan ini tidak dapat dibatalkan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }
                    fetchJson(`${baseUrl}/ajax/master?action=${config.deleteAction}`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: itemId, csrf_token: getCsrfTokenValue() }),
                    })
                        .then(() => {
                            loadItems(section, tableBody, config);
                            Swal.fire({ icon: 'success', title: 'Terhapus', text: `${config.title} berhasil dihapus.` });
                        })
                        .catch((error) => {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
                        });
                });
            }
        });
    }

    function fillForm(form, item, config) {
        if (!form) {
            return;
        }
        Object.entries(config.fields || {}).forEach(([key, field]) => {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
                if (field === 'select') {
                    input.value = item[key] ?? '';
                } else {
                    input.value = item[key] ?? '';
                }
            }
        });
        if (form.querySelector('[name="id"]')) {
            form.querySelector('[name="id"]').value = item.id ?? '';
        }
    }

    function renderRows(items, tableBody, config) {
        if (!tableBody) {
            return;
        }
        if (!Array.isArray(items) || items.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data.</td></tr>';
            return;
        }

        tableBody.innerHTML = items.map((item) => `
            <tr>
                ${config.columns.map((column) => `<td>${escapeHtml(item[column.key] ?? '')}</td>`).join('')}
                <td>
                    <div class="device-action-group">
                        <button type="button" class="btn-clay-action btn-edit" data-item="${escapeHtml(JSON.stringify(item))}" data-action="edit"><i class="bi bi-pencil"></i> Edit</button>
                        <button type="button" class="btn-clay-action btn-delete" data-id="${escapeHtml(item.id)}" data-action="delete" title="Hapus"><i class="bi bi-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    function loadItems(section, tableBody, config) {
        fetchJson(`${baseUrl}/ajax/master?action=${section}`)
            .then((items) => renderRows(items, tableBody, config))
            .catch((error) => {
                console.error(error);
                if (tableBody) {
                    tableBody.innerHTML = '<tr><td colspan="10" class="text-center text-muted py-4">Gagal memuat data.</td></tr>';
                }
            });
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('divisionTableBody')) {
            initSection('divisions', {
                title: 'Divisi',
                tableBodySelector: '#divisionTableBody',
                formSelector: '#divisionForm',
                modalSelector: '#divisionModal',
                modalTitleSelector: '#divisionModalTitle',
                openButtonSelector: '[data-open-division]',
                editButtonSelector: '[data-action="edit"]',
                deleteButtonSelector: '[data-action="delete"]',
                createAction: 'create_division',
                updateAction: 'update_division',
                deleteAction: 'delete_division',
                fields: { name: 'text', description: 'text' },
                columns: [
                    { key: 'name' },
                    { key: 'description' },
                    { key: 'created_at' },
                ],
            });
        }

        if (document.getElementById('employeeTableBody')) {
            initSection('employees', {
                title: 'Karyawan',
                tableBodySelector: '#employeeTableBody',
                formSelector: '#employeeForm',
                modalSelector: '#employeeModal',
                modalTitleSelector: '#employeeModalTitle',
                openButtonSelector: '[data-open-employee]',
                editButtonSelector: '[data-action="edit"]',
                deleteButtonSelector: '[data-action="delete"]',
                createAction: 'create_employee',
                updateAction: 'update_employee',
                deleteAction: 'delete_employee',
                fields: { division_id: 'select', employee_code: 'text', full_name: 'text', position: 'text', email: 'text', phone: 'text', is_active: 'select' },
                columns: [
                    { key: 'employee_code' },
                    { key: 'full_name' },
                    { key: 'position' },
                    { key: 'division_name' },
                    { key: 'email' },
                    { key: 'phone' },
                ],
            });
        }

        if (document.getElementById('userTableBody')) {
            initSection('users', {
                title: 'User',
                tableBodySelector: '#userTableBody',
                formSelector: '#userForm',
                modalSelector: '#userModal',
                modalTitleSelector: '#userModalTitle',
                openButtonSelector: '[data-open-user]',
                editButtonSelector: '[data-action="edit"]',
                deleteButtonSelector: '[data-action="delete"]',
                createAction: 'create_user',
                updateAction: 'update_user',
                deleteAction: 'delete_user',
                fields: { role_id: 'select', full_name: 'text', username: 'text', email: 'text', password: 'password', is_active: 'select' },
                columns: [
                    { key: 'full_name' },
                    { key: 'username' },
                    { key: 'email' },
                    { key: 'role_name' },
                    { key: 'last_login_at' },
                ],
            });
        }
    });
})();
