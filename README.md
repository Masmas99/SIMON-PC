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

- **Dashboard Realtime** — Statistik perangkat (*Total, Online, Offline, Employees, Active Alert*), grafik **Tren Perangkat Online 24 Jam Terakhir**, aktivitas terbaru, serta riwayat perintah & perangkat.
- **Monitoring Realtime & History** — Pemantauan status online/offline, CPU, RAM, Disk, jaringan, suhu, uptime, serta preview screenshot layar endpoint setiap 60 detik.
- **Remote Commands & Modern Desktop Popup** — Kirim perintah jarak jauh (*Restart, Shutdown, Sleep, Lock, Logoff, Popup Message*) dengan tampilan popup notifikasi desktop **Claymorphism** modern.
- **One-Line PowerShell Client Installer** — File agent dilayani langsung dari server Laravel; pada PC client cukup tempel 1 baris perintah `irm ... | iex` di PowerShell tanpa copy file manual.
- **Hardware & Software Inventory** — Inventaris spesifikasi hardware dan daftar software terinstal per perangkat lengkap dengan dropdown pencarian (*searchable select*).
- **Alert Engine & Auto-Prune Mingguan** — Deteksi otomatis perangkat offline & lonjakan resource, serta pembersihan otomatis file screenshot setiap **hari Minggu pukul 00:00 WIB (`Asia/Jakarta`)** agar penyimpanan server tetap hemat.
- **Manajemen Master Data & RBAC** — Manajemen Devices (hostname custom), Employees, Divisions, Users (`Super Admin`, `Admin`, `Viewer`), Reports, dan Settings (registrasi publik dinonaktifkan).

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
- Python **3.10+** (`python` / `py` tersedia di PATH)

---

## Instalasi Server (Ubuntu VPS / Lokal)

### 1. Clone Repository & Install Dependensi
```bash
git clone https://github.com/Masmas99/SIMON-PC.git
cd SIMON-PC
composer install --no-dev --optimize-autoloader
npm install && npm run build
```

### 2. Konfigurasi Environment
```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi utama di `.env`:
```env
APP_NAME="SIMON-PC"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simon_pc
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda

EDMMS_APP_NAME="Sistem Informasi Monitoring PC"
EDMMS_SHORT_NAME="SIMON-PC"
EDMMS_AGENT_MASTER_KEY=ganti-dengan-random-secret-key
```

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

> Segera ubah password default melalui menu **Settings** atau **User Management** saat digunakan di server production.

### 4. Permission Folder (Linux VPS)
```bash
mkdir -p public/assets/uploads/screenshots
sudo chown -R www-data:www-data storage bootstrap/cache public/assets/uploads/screenshots
sudo chmod -R 775 storage bootstrap/cache public/assets/uploads/screenshots
```

### 5. Aktifkan Laravel Scheduler (Cron)
Menjalankan pengecekan perangkat offline (`devices:check-offline` tiap menit) dan pembersihan screenshot otomatis (`screenshots:prune` setiap Minggu 00:00 WIB):

```bash
sudo crontab -u www-data -e
```
Tambahkan baris berikut:
```cron
* * * * * cd /var/www/SIMON-PC && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

---

## Menghubungkan PC Client

1. Buka menu **Devices** → klik **Tambah Device**, masukkan **Hostname** (misal `LAB-RPL-01`) dan **Server / Agent URL** (misal `https://domain-anda.com`).
2. Salin **Perintah Koneksi** yang muncul, lalu tempel di PowerShell PC client:
   ```powershell
   irm "https://domain-anda.com/agent/run.ps1?uuid=<AGENT_UUID>&token=<API_TOKEN>" | iex
   ```
3. Script akan otomatis mengunduh `agent.py`, `popup_message.py`, & `requirements.txt` langsung dari server Anda, menginstall dependensi Python yang diperlukan, lalu menjalankan agent.

### Video Panduan Menghubungkan PC Client

<p align="center">
  <video src="https://github.com/Masmas99/SIMON-PC/raw/main/docs/videos/cara-menghubungkan-client.mp4" controls width="100%"></video>
</p>
<p align="center">
  <a href="docs/videos/cara-menghubungkan-client.mp4"><strong>▶ Tonton / Unduh Video Dokumentasi (cara-menghubungkan-client.mp4)</strong></a>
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

<p align="center">
  Dibuat untuk kebutuhan pemantauan &amp; pengelolaan komputer endpoint secara terpusat — <strong>SIMON-PC</strong>.
</p>
