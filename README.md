<p align="center">
  <img src="public/img/simon-pc-logo.png" alt="SIMON-PC Logo" width="110" />
</p>

<h1 align="center">SIMON-PC</h1>

<p align="center">
  <strong>Sistem Informasi Monitoring PC</strong><br />
  Platform pemantauan &amp; manajemen perangkat komputer endpoint secara realtime berbasis Laravel &amp; Python Agent dengan antarmuka Claymorphism.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL 8" />
  <img src="https://img.shields.io/badge/Python-3.10+-3776AB?style=for-the-badge&logo=python&logoColor=white" alt="Python 3" />
  <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5" />
  <img src="https://img.shields.io/badge/Leaflet-1.9-199900?style=for-the-badge&logo=leaflet&logoColor=white" alt="Leaflet" />
  <img src="https://img.shields.io/badge/Chart.js-4-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white" alt="Chart.js" />
  <img src="https://img.shields.io/badge/PWA-Ready-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white" alt="PWA Ready" />
</p>

---

## Demonstrasi Sistem

<p align="center">
  <img src="docs/screenshots/dashboard.jpg" alt="Dashboard SIMON-PC" width="100%" />
</p>
<p align="center">
  <em>Dashboard utama SIMON-PC bertema Claymorphism dengan statistik perangkat, grafik tren perangkat online 24 jam terakhir, dan aktivitas sistem secara realtime.</em>
</p>

<br />

<table>
  <tr>
    <td width="50%" align="center">
      <img src="docs/screenshots/monitoring-realtime.jpg" alt="Monitoring Realtime SIMON-PC" width="100%" />
      <br />
      <em>Monitoring Realtime — Pantau tangkapan layar seluruh PC endpoint secara langsung dalam tampilan grid.</em>
    </td>
    <td width="50%" align="center">
      <img src="docs/screenshots/remote-commands.jpg" alt="Remote Commands SIMON-PC" width="100%" />
      <br />
      <em>Remote Commands — Kirim perintah restart, shutdown, lock, atau popup message dan pantau status eksekusinya.</em>
    </td>
  </tr>
</table>

---

## Fitur Utama

- **Dashboard Realtime** — Statistik perangkat (*Total, Online, Offline, Employees, Active Alert*), grafik **Tren Perangkat Online vs Offline 24 Jam Terakhir**, aktivitas terbaru, serta riwayat perintah & perangkat.
- **Monitoring Realtime & History** — Pemantauan status online/offline, CPU, RAM, Disk, jaringan, baterai (indikator merah untuk baterai rendah ≤ 20%), suhu, uptime, serta preview screenshot layar endpoint berzona waktu **WIB**.
- **Peta Lokasi Device (Live Map & GPS)** — Peta interaktif berbasis **Leaflet.js + OpenStreetMap / Satelit** (`/monitoring/map`) yang otomatis melacak lokasi akurat device via **Windows Location Service (GPS/Wi-Fi)** sejak instalasi `run.ps1`, auto-update setiap perpindahan lokasi, lengkap dengan fitur **Pin Manual** & tombol **Buka di Google Maps**.
- **Remote Commands, Broadcast, Cancel & Wake-on-LAN** — Kirim perintah jarak jauh (*Restart, Shutdown, Sleep, Lock, Logoff, Popup Message, Wake-on-LAN*) ke 1 perangkat, **Semua Device**, atau **Semua Device Online**, mendukung **Pembatalan Perintah** (*Cancel* satuan & *Batalkan Semua Pending*), popup notifikasi desktop **Claymorphism** modern, serta relay/broadcast **Wake-on-LAN**.
- **Silent Auto-Start, Auto-Update Otomatis & Self-Uninstall** — 1 baris perintah universal yang bisa langsung dijalankan di **CMD maupun PowerShell** (lengkap dengan banner biru `SIMON-PC`, animasi *loading bar*, dan proteksi `Ctrl+C` selama instalasi), tombol **Koneksi** langsung di kolom aksi tabel Devices, *fast-boot* non-blocking (`v1.3.2`), **Auto-Update Agent 100% Otomatis** saat versi server lebih baru (dengan validasi `py_compile`), serta *Auto Self-Uninstall* saat device dihapus dari dashboard.
- **Progressive Web App (PWA)** — Dapat di-install langsung sebagai aplikasi *standalone* di Android, iOS, Windows, dan macOS melalui popup install Claymorphism di pojok kanan bawah, lengkap dengan ikon aplikasi, *App Shortcuts* (Dashboard, Devices, Map), cache *Network-First* untuk aset JS/CSS, dan halaman offline Claymorphism.
- **Hardware & Software Inventory Lengkap** — Deteksi otomatis CPU, RAM, Disk, GPU, Motherboard, BIOS, **Monitor**, **Printer**, **Public IP**, dan seluruh **Software Terinstal** (`winreg`, 100% silent), dilengkapi dropdown pencarian (*searchable select*).
- **Alert Engine & Auto-Prune Harian** — Deteksi otomatis perangkat offline & lonjakan resource (dengan resolve permanen oleh admin), serta pembersihan otomatis file screenshot setiap **hari pukul 00:00 WIB (`Asia/Jakarta`)** agar penyimpanan server tetap hemat dan ringan.
- **Manajemen Master Data & RBAC** — Manajemen Devices (hostname custom tidak tertimpa OS), Employees, Divisions, Users (`Super Admin`, `Admin`, `Viewer`), Reports, dan Settings (registrasi publik dinonaktifkan + Open Graph logo siap share).

---

## Arsitektur Singkat

```text
Browser Administrator (Claymorphism Dashboard)
        │
        │ HTTPS (Blade + AJAX + CSRF)
        ▼
Laravel 13 Server ──── MySQL 8 (ruls / simon_pc)
        ▲
        │ REST API JSON (/api/agent/*, X-API-KEY + UUID + Token)
        │
Python Agent (Windows / Linux Endpoint)
```

---

## Persyaratan Sistem

### Server
- PHP **8.3+** (`pdo_mysql`, `mbstring`, `xml`, `fileinfo`, `gd`, `curl`)
- Composer **2.x** & Node.js **18+**
- MySQL **8.0+** / MariaDB kompatibel
- Nginx / Apache dengan document root mengarah ke folder **`public/`**

### PC Client (Endpoint)
- Windows 10 / 11 (atau Linux)
- Python **3.10+** *(opsional di Windows — otomatis diinstall silent tanpa hak Admin oleh `run.ps1` jika belum ada)*

---

## Instalasi Server (Ubuntu VPS / Lokal)

### 1. Clone Repository & Install Dependensi
```bash
git clone https://github.com/Masmas99/SIMON-PC.git
cd SIMON-PC
composer install --no-dev --optimize-autoloader
npm install && npm run build
```

### 2. Konfigurasi Environment (`.env`)
```bash
cp .env.example .env
php artisan key:generate
```

Generate kunci rahasia unik `EDMMS_AGENT_MASTER_KEY` (64 karakter hex acak — **wajib unik untuk setiap server/sekolah**):
```bash
openssl rand -hex 32
```

Sesuaikan konfigurasi utama di `.env`:
```env
APP_NAME="SIMON-PC"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
APP_TIMEZONE=Asia/Jakarta
SESSION_SECURE_COOKIE=true

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simon_pc
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda

# Konfigurasi SIMON-PC (config/simonpc.php)
EDMMS_APP_NAME="Sistem Informasi Monitoring PC"
EDMMS_SHORT_NAME="SIMON-PC"
EDMMS_AGENT_MASTER_KEY=<tempel-hasil-openssl-rand-hex-32>
EDMMS_OFFLINE_THRESHOLD_SECONDS=20

# Cloudflare Turnstile / Login CAPTCHA (opsional — kosongkan jika dipakai offline di LAN lokal)
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
```

> **Catatan Cloudflare Turnstile:** Buat widget gratis di [Cloudflare Dashboard → Turnstile](https://dash.cloudflare.com/) dengan Hostname sesuai `APP_URL`, lalu tempel **Site Key** & **Secret Key** ke `.env`. Setelah mengubah `.env`, selalu jalankan `php artisan optimize:clear`.

### 3. Migrasi Database & Seeder Awal
```bash
php artisan migrate --seed --force
```
Seeder awal membuat 3 role beserta 3 akun default (password default: `simonpc`):

| Role | Username | Email | Password |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `superadmin` | `superadmin@simonpc.com` | `simonpc` |
| **Admin** | `admin` | `admin@simonpc.com` | `simonpc` |
| **Viewer** | `viewer` | `viewer@simonpc.com` | `simonpc` |

> Segera ubah password default (minimal **8 karakter**) melalui menu **Settings** atau **User Management** saat digunakan di server production/sekolah.

### 4. Permission Folder Privat (Linux VPS)
Screenshot disimpan di direktori privat (`storage/app/private/screenshots`, hanya bisa diakses setelah login):
```bash
mkdir -p storage/app/private/screenshots
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
php artisan optimize:clear
```

### 5. Aktifkan Laravel Scheduler (Cron)
Menjalankan pengecekan perangkat offline (`devices:check-offline` tiap menit) dan pembersihan screenshot otomatis (`screenshots:prune` setiap hari pukul 00:00 WIB):

```bash
(sudo crontab -u www-data -l 2>/dev/null | grep -v 'SIMON-PC.*schedule:run'; echo '* * * * * cd /var/www/SIMON-PC && /usr/bin/php artisan schedule:run >> /dev/null 2>&1') | sudo crontab -u www-data -
sudo crontab -u www-data -l
sudo -u www-data bash -c "cd /var/www/SIMON-PC && php artisan schedule:list"
```

---

## Menghubungkan & Melepas PC Client

### Menghubungkan (1 Baris CMD / PowerShell — Otomatis Silent & Auto-Start)
1. Buka menu **Devices** → klik **Tambah Device** (atau klik tombol **Koneksi** di kolom Aksi pada device yang sudah ada).
2. Salin **Perintah Koneksi** yang muncul, lalu tempel di **CMD** atau **PowerShell** PC client:
   ```cmd
   powershell -NoProfile -ExecutionPolicy Bypass -Command "irm 'https://domain-anda.com/agent/run.ps1?uuid=<AGENT_UUID>&token=<API_TOKEN>' | iex"
   ```
3. Script akan otomatis (dengan banner `SIMON-PC` & animasi *loading bar*):
   - Mengunduh `agent.py`, `popup_message.py`, & `requirements.txt` langsung dari server Anda ke `%LOCALAPPDATA%\SIMON-PC\agent`.
   - Menginstall dependensi Python (`psutil`, `pillow`, `pyautogui`) secara senyap jika belum ada.
   - Mendeteksi & mengirim lokasi akurat perangkat via **Windows Location Service (GPS/Wi-Fi)**.
   - Menanam launcher silent (`launch_silent.vbs` via `wscript.exe`) di Windows Startup (`HKCU\...\Run`, tanpa hak Admin) dan langsung menjalankannya di background.
   - Setelah muncul pesan sukses, jendela CMD/PowerShell boleh langsung ditutup. Untuk update versi agent berikutnya, seluruh PC client akan **auto-update otomatis** saat heartbeat tanpa perlu menjalankan ulang perintah ini.

### Melepas Agent dari PC Client
- **Otomatis (Auto-Uninstall):** cukup klik **Hapus** pada device di halaman `/devices`. Saat heartbeat berikutnya (~5 detik), agent otomatis menghapus dirinya dari Windows Startup dan menghentikan prosesnya sendiri.
- **Manual (PowerShell di PC client):**
  ```powershell
  Get-CimInstance Win32_Process | Where-Object { $_.CommandLine -like '*agent.py*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }
  Remove-ItemProperty -Path 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Run' -Name 'SIMON-PC-Agent' -ErrorAction SilentlyContinue
  Remove-Item -Path "$env:LOCALAPPDATA\SIMON-PC" -Recurse -Force -ErrorAction SilentlyContinue
  ```

### Demo Menghubungkan PC Client

<p align="center">
  <img src="docs/videos/cara-menghubungkan-client.gif" alt="Panduan Menghubungkan PC Client SIMON-PC" width="100%" />
</p>
<p align="center">
  <em>Alur menambahkan device di dashboard dan menghubungkan PC client cukup dengan 1 baris perintah PowerShell.</em>
</p>

---

## RESTful Agent API

Semua request agent wajib menyertakan header `X-API-KEY: <EDMMS_AGENT_MASTER_KEY>` dan body JSON.

| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `POST` | `/api/agent/register` | Registrasi & pembaruan identitas device |
| `POST` | `/api/agent/heartbeat` | Heartbeat status online perangkat |
| `POST` | `/api/agent/status` | Kirim metrik CPU, RAM, Disk, jaringan, suhu, uptime |
| `POST` | `/api/agent/hardware` | Kirim snapshot spesifikasi hardware |
| `POST` | `/api/agent/software` | Kirim daftar software terinstal |
| `POST` | `/api/agent/processes` | Kirim daftar proses berjalan |
| `POST` | `/api/agent/screenshot` | Upload screenshot layar (Base64 JPEG) |
| `POST` | `/api/agent/commands/pending` | Ambil perintah remote yang menunggu eksekusi |
| `POST` | `/api/agent/commands/result` | Laporkan hasil eksekusi perintah remote |

---

## Artisan Commands

```bash
# Cek perangkat yang melewati batas waktu heartbeat dan tandai offline
php artisan devices:check-offline

# Simulasi pembersihan screenshot tanpa menghapus file
php artisan screenshots:prune --dry-run

# Hapus seluruh screenshot dan reset tabel device_screenshots
php artisan screenshots:prune
```
---

## Contributors

<a href="https://github.com/Masmas99/SIMON-PC/graphs/contributors">
  <img src="https://contrib.rocks/image?repo=Masmas99/SIMON-PC" alt="Contributors SIMON-PC" />
</a>

---

<p align="center">
  Dibuat untuk kebutuhan pemantauan &amp; pengelolaan komputer endpoint secara terpusat — <strong>SIMON-PC</strong>.
</p>
