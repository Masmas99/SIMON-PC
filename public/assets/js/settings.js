(function () {
    'use strict';

    const baseUrl = window.edmmsBaseUrl || '';

    function getCsrfTokenValue() {
        const field = document.querySelector('input[name="csrf_token"]');
        return field?.value || '';
    }

    function handlePasswordSubmit(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const formData = new FormData(form);
        const oldPassword = formData.get('old_password');
        const password = formData.get('password');
        const confirm = formData.get('confirm_password');

        if (!oldPassword) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Password lama wajib diisi.' });
            return;
        }

        if (password !== confirm) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: 'Konfirmasi password tidak cocok.' });
            return;
        }

        fetch(`${baseUrl}/ajax/settings`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ old_password: oldPassword, password, csrf_token: getCsrfTokenValue() }),
        })
            .then(async (response) => {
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
                form.reset();
                Swal.fire({ icon: 'success', title: 'Berhasil', text: 'Password berhasil diperbarui.' });
            })
            .catch((error) => {
                Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
            });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('passwordForm');
        if (form) {
            form.addEventListener('submit', handlePasswordSubmit);
        }
    });
})();
