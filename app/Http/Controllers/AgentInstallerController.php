<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AgentInstallerController extends Controller
{
    private const ALLOWED_FILES = [
        'agent.py',
        'popup_message.py',
        'requirements.txt',
    ];

    public function download(string $file): BinaryFileResponse
    {
        if (! in_array($file, self::ALLOWED_FILES, true)) {
            abort(404);
        }

        $path = base_path('agent' . DIRECTORY_SEPARATOR . $file);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function runScript(Request $request): Response
    {
        $uuid = trim((string) $request->query('uuid', ''));
        $token = trim((string) $request->query('token', ''));

        if ($uuid === '' || $token === '') {
            abort(400, 'Parameter uuid dan token wajib diisi.');
        }

        $device = Device::where('agent_uuid', $uuid)
            ->where('is_active', true)
            ->first();

        if (! $device || ! hash_equals($device->api_token, $token)) {
            abort(403, 'Kredensial device tidak valid.');
        }

        $serverUrl = rtrim((string) ($device->server_url ?: $request->getSchemeAndHttpHost()), '/');
        $serverUrl = preg_replace('#/agent$#i', '', $serverUrl) ?? $serverUrl;
        $masterKey = (string) config('edmms.agent_master_key');

        $script = <<<PS1
\$ErrorActionPreference = 'Stop'
\$ServerUrl = '{$serverUrl}'
\$MasterKey = '{$masterKey}'
\$AgentUuid = '{$uuid}'
\$ApiToken  = '{$token}'

\$AgentDir = Join-Path \$env:LOCALAPPDATA 'SIMON-PC\\agent'
New-Item -ItemType Directory -Force -Path \$AgentDir | Out-Null

Write-Host '[SIMON-PC] Mengunduh file agent terbaru dari server...' -ForegroundColor Cyan
foreach (\$f in @('agent.py', 'popup_message.py', 'requirements.txt')) {
    Invoke-WebRequest -UseBasicParsing -Uri "\$ServerUrl/agent/download/\$f" -OutFile (Join-Path \$AgentDir \$f)
}

\$PythonInfo = Get-Command python -ErrorAction SilentlyContinue
if (-not \$PythonInfo) {
    \$PythonInfo = Get-Command py -ErrorAction SilentlyContinue
}
if (-not \$PythonInfo) {
    throw 'Python tidak ditemukan. Install Python 3 terlebih dahulu (winget install Python.Python.3.13).'
}

\$PythonExe = \$PythonInfo.Source
\$PythonDir = Split-Path -Path \$PythonExe -Parent
\$PythonwCandidate = Join-Path \$PythonDir 'pythonw.exe'
\$RunnerExe = if (Test-Path \$PythonwCandidate) { \$PythonwCandidate } else { \$PythonExe }

Write-Host '[SIMON-PC] Memeriksa dependensi Python...' -ForegroundColor Cyan
\$PrevEap = \$ErrorActionPreference
\$ErrorActionPreference = 'Continue'
& \$PythonExe -c "import importlib.util, sys; missing = [m for m in ('psutil','PIL','pyautogui') if importlib.util.find_spec(m) is None]; sys.exit(1 if missing else 0)"
if (\$LASTEXITCODE -ne 0) {
    Write-Host '[SIMON-PC] Menginstall dependensi (psutil, pillow, pyautogui)...' -ForegroundColor Yellow
    & \$PythonExe -m pip install --quiet -r (Join-Path \$AgentDir 'requirements.txt')
}
\$ErrorActionPreference = \$PrevEap

# Hentikan instance agent lama jika sudah berjalan
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object {
    \$_.CommandLine -like '*SIMON-PC\\agent\\agent.py*'
} | ForEach-Object {
    Stop-Process -Id \$_.ProcessId -Force -ErrorAction SilentlyContinue
}

# Simpan launcher VBScript agar 100% tanpa jendela CMD/PowerShell saat startup maupun saat berjalan
\$AgentScript = Join-Path \$AgentDir 'agent.py'
\$VbsPath = Join-Path \$AgentDir 'launch_silent.vbs'
\$VbsContent = @"
Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = "\$AgentDir"
WshShell.Run """\$RunnerExe"" ""\$AgentScript"" ""\$ServerUrl"" ""\$MasterKey"" ""\$AgentUuid"" ""\$ApiToken""", 0, False
"@
Set-Content -Path \$VbsPath -Value \$VbsContent -Encoding ASCII

# Daftarkan auto-start di Windows Startup (Current User, tanpa hak Admin, 100% silent via wscript.exe)
\$RegPath = 'HKCU:\\Software\\Microsoft\\Windows\\CurrentVersion\\Run'
Set-ItemProperty -Path \$RegPath -Name 'SIMON-PC-Agent' -Value ('wscript.exe "{0}"' -f \$VbsPath)

# Deteksi & kirim lokasi device langsung saat instalasi (via Windows Location Service)
Write-Host '[SIMON-PC] Mendeteksi lokasi device...' -ForegroundColor Cyan
try {
    Add-Type -AssemblyName System.Device -ErrorAction Stop
    \$Watcher = New-Object System.Device.Location.GeoCoordinateWatcher([System.Device.Location.GeoPositionAccuracy]::High)
    \$Watcher.Start()
    \$Limit = (Get-Date).AddSeconds(8)
    while ((\$Watcher.Status -ne 'Ready') -and (\$Watcher.Permission -ne 'Denied') -and ((Get-Date) -lt \$Limit)) {
        Start-Sleep -Milliseconds 200
    }
    \$Coord = \$Watcher.Position.Location
    \$Watcher.Stop()

    if (\$Coord -and -not \$Coord.IsUnknown) {
        \$Ci = [System.Globalization.CultureInfo]::InvariantCulture
        \$LatVal = [double]\$Coord.Latitude
        \$LngVal = [double]\$Coord.Longitude
        \$Payload = @{
            agent_uuid      = \$AgentUuid
            api_token       = \$ApiToken
            hostname        = \$env:COMPUTERNAME
            computer_name   = \$env:COMPUTERNAME
            latitude        = \$LatVal
            longitude       = \$LngVal
            location_source = 'gps'
        } | ConvertTo-Json -Compress

        Invoke-RestMethod -Uri "\$ServerUrl/api/agent/heartbeat" -Method Post -Headers @{ 'X-API-KEY' = \$MasterKey } -ContentType 'application/json' -Body \$Payload -TimeoutSec 10 | Out-Null
        Write-Host ("[SIMON-PC] Lokasi akurat terkirim: {0}, {1}" -f \$LatVal.ToString(\$Ci), \$LngVal.ToString(\$Ci)) -ForegroundColor Green
    } else {
        Write-Host '[SIMON-PC] Lokasi GPS Windows belum tersedia (pastikan Settings > Privacy & security > Location aktif).' -ForegroundColor Yellow
    }
} catch {
    Write-Host '[SIMON-PC] Melewati deteksi lokasi awal (agent akan mencoba ulang otomatis di background).' -ForegroundColor Yellow
}

# Jalankan agent sekarang di background tanpa jendela CMD
Start-Process -FilePath 'wscript.exe' -ArgumentList ('"{0}"' -f \$VbsPath) -WorkingDirectory \$AgentDir -WindowStyle Hidden

Write-Host ''
Write-Host '[SIMON-PC] BERHASIL! Agent sudah tertanam di background dan otomatis aktif saat Windows menyala.' -ForegroundColor Green
Write-Host '[SIMON-PC] Anda boleh menutup jendela PowerShell ini sekarang.' -ForegroundColor Green
PS1;

        return response($script, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
