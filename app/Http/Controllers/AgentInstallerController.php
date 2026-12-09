<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\JsonResponse;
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

    public static function latestAgentVersion(): string
    {
        $path = base_path('agent' . DIRECTORY_SEPARATOR . 'agent.py');
        if (is_file($path)) {
            $head = @file_get_contents($path, false, null, 0, 4096);
            if (is_string($head) && preg_match('/AGENT_VERSION\s*=\s*["\']([0-9]+\.[0-9]+\.[0-9]+)["\']/', $head, $m)) {
                return $m[1];
            }
        }

        return '1.3.0';
    }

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

    public function manifest(): JsonResponse
    {
        $files = [];
        foreach (self::ALLOWED_FILES as $file) {
            $path = base_path('agent' . DIRECTORY_SEPARATOR . $file);
            if (is_file($path)) {
                $files[$file] = hash_file('sha256', $path);
            }
        }

        return response()->json([
            'success' => true,
            'version' => self::latestAgentVersion(),
            'files' => $files,
        ]);
    }

    public function runScript(Request $request): Response
    {
        $uuid = trim((string) $request->query('uuid', ''));
        $token = trim((string) $request->query('token', ''));

        if (
            ! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $uuid)
            || ! preg_match('/^[A-Za-z0-9_-]{16,128}$/', $token)
        ) {
            abort(400, 'Format uuid atau token tidak valid.');
        }

        $device = Device::where('agent_uuid', $uuid)
            ->where('is_active', true)
            ->first();

        if (! $device || ! hash_equals($device->api_token, $token)) {
            abort(403, 'Kredensial device tidak valid.');
        }

        $masterKey = trim((string) config('simonpc.agent_master_key', ''));
        if ($masterKey === '') {
            abort(500, 'EDMMS_AGENT_MASTER_KEY belum dikonfigurasi di server.');
        }

        // Prioritize canonical config('app.url') as the trusted server origin (avoid trusting raw HTTP Host header)
        $trustedOrigin = rtrim((string) (config('app.url') ?: $request->getSchemeAndHttpHost()), '/');
        $candidateUrl = rtrim((string) ($device->server_url ?: $trustedOrigin), '/');
        $candidateUrl = preg_replace('#/agent$#i', '', $candidateUrl) ?? $candidateUrl;

        $appHost = strtolower((string) parse_url($trustedOrigin, PHP_URL_HOST));
        $candidateScheme = strtolower((string) parse_url($candidateUrl, PHP_URL_SCHEME));
        $candidateHost = strtolower((string) parse_url($candidateUrl, PHP_URL_HOST));

        if (
            ! filter_var($candidateUrl, FILTER_VALIDATE_URL)
            || ! in_array($candidateScheme, ['https', 'http'], true)
            || $appHost === ''
            || $candidateHost !== $appHost
            || preg_match('/[\r\n\'"]/', $candidateUrl)
        ) {
            $serverUrl = $trustedOrigin;
        } else {
            $serverUrl = $candidateUrl;
        }

        $psEscape = static fn (string $v): string => str_replace("'", "''", preg_replace('/[\r\n\x00]/', '', $v) ?? $v);
        $psServerUrl = $psEscape($serverUrl);
        $psMasterKey = $psEscape($masterKey);
        $psUuid = $psEscape($uuid);
        $psToken = $psEscape($token);

        $script = <<<PS1
\$ErrorActionPreference = 'Stop'
\$ServerUrl = '{$psServerUrl}'
\$MasterKey = '{$psMasterKey}'
\$AgentUuid = '{$psUuid}'
\$ApiToken  = '{$psToken}'

try { [Console]::TreatControlCAsInput = \$true } catch {}
try {

\$SimonCurrentPct = 0
\$SimonFrames = @('|', '/', '-', '\\')

function Show-SimonProgress([int]\$Target) {
    \$Total = 30
    while (\$script:SimonCurrentPct -lt \$Target) {
        \$script:SimonCurrentPct = [math]::Min(\$Target, \$script:SimonCurrentPct + 3)
        \$Pct = \$script:SimonCurrentPct
        \$Filled = [math]::Floor((\$Pct / 100) * \$Total)
        if (\$Pct -ge 100) {
            \$Bar = '=' * \$Total
            \$Spinner = 'OK'
            \$Color = 'Green'
        } else {
            \$Head = if (\$Filled -gt 0 -and \$Filled -lt \$Total) { '>' } else { '' }
            \$EqCount = if (\$Head -ne '') { \$Filled - 1 } else { \$Filled }
            \$SpCount = \$Total - \$Filled
            \$Bar = ('=' * \$EqCount) + \$Head + (' ' * \$SpCount)
            \$Spinner = ' ' + \$script:SimonFrames[\$Pct % 4]
            \$Color = 'Blue'
        }
        Write-Host -NoNewline ("`r  {0} [{1}] {2,3}%" -f \$Spinner, \$Bar, \$Pct) -ForegroundColor \$Color
        Start-Sleep -Milliseconds 25
    }
}

Write-Host ''
Write-Host '      _____ ____ __  ___ ____   _   __      ____   ______' -ForegroundColor Blue
Write-Host '     / ___//  _//  |/  // __ \\ / | / /     / __ \\ / ____/' -ForegroundColor Blue
Write-Host '     \\__ \\ / / / /|_/ // / / //  |/ /_____/ /_/ // /     ' -ForegroundColor Blue
Write-Host '    ___/ // / / /  / // /_/ // /|  /_____/ ____// /___   ' -ForegroundColor Blue
Write-Host '   /____/___//_/  /_/ \\____//_/ |_/     /_/     \\____/   ' -ForegroundColor Blue
Write-Host ''
Show-SimonProgress 15

\$AgentDir = Join-Path \$env:LOCALAPPDATA 'SIMON-PC\\agent'
New-Item -ItemType Directory -Force -Path \$AgentDir | Out-Null

foreach (\$f in @('agent.py', 'popup_message.py', 'requirements.txt')) {
    Invoke-WebRequest -UseBasicParsing -Uri "\$ServerUrl/agent/download/\$f" -OutFile (Join-Path \$AgentDir \$f) | Out-Null
}
Show-SimonProgress 35

\$LocalPyDir = Join-Path \$env:LOCALAPPDATA 'SIMON-PC\\python'

function Find-SimonPython {
    \$Candidates = @()
    \$ManagedPy = Join-Path \$LocalPyDir 'python.exe'
    if (Test-Path \$ManagedPy) { \$Candidates += \$ManagedPy }

    foreach (\$cmdName in @('python', 'py')) {
        \$cmd = Get-Command \$cmdName -ErrorAction SilentlyContinue
        if (\$cmd -and \$cmd.Source -and (\$cmd.Source -notlike '*WindowsApps*')) {
            \$Candidates += \$cmd.Source
        }
    }

    foreach (\$pattern in @(
        (Join-Path \$env:LOCALAPPDATA 'Programs\\Python\\Python3*\\python.exe'),
        'C:\\Python3*\\python.exe'
    )) {
        Get-Item -Path \$pattern -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | ForEach-Object {
            \$Candidates += \$_.FullName
        }
    }

    \$Prev = \$ErrorActionPreference
    \$ErrorActionPreference = 'Continue'
    foreach (\$cand in (\$Candidates | Select-Object -Unique)) {
        if (Test-Path \$cand) {
            & \$cand --version *>\$null
            if (\$LASTEXITCODE -eq 0) {
                \$ErrorActionPreference = \$Prev
                return \$cand
            }
        }
    }
    \$ErrorActionPreference = \$Prev
    return \$null
}

\$PythonExe = Find-SimonPython
if (-not \$PythonExe) {
    Show-SimonProgress 40
    \$PyFile = if ([Environment]::Is64BitOperatingSystem) { 'python-3.12.8-amd64.exe' } else { 'python-3.12.8.exe' }
    \$PyUrl = "https://www.python.org/ftp/python/3.12.8/\$PyFile"
    \$PySetup = Join-Path \$env:TEMP 'simon-python-setup.exe'
    Invoke-WebRequest -UseBasicParsing -Uri \$PyUrl -OutFile \$PySetup | Out-Null
    Show-SimonProgress 48
    Start-Process -FilePath \$PySetup -ArgumentList @('/quiet', 'InstallAllUsers=0', 'PrependPath=0', 'Include_test=0', 'Include_doc=0', 'Include_launcher=0', "TargetDir=\$LocalPyDir") -Wait -WindowStyle Hidden
    Remove-Item -Path \$PySetup -Force -ErrorAction SilentlyContinue
    \$PythonExe = Find-SimonPython
}

if (-not \$PythonExe) {
    Write-Host ''
    throw 'Gagal menyiapkan Python otomatis. Pastikan perangkat terhubung ke internet lalu coba lagi.'
}

\$PythonDir = Split-Path -Path \$PythonExe -Parent
\$PythonwCandidate = Join-Path \$PythonDir 'pythonw.exe'
\$RunnerExe = if (Test-Path \$PythonwCandidate) { \$PythonwCandidate } else { \$PythonExe }

\$PrevEap = \$ErrorActionPreference
\$ErrorActionPreference = 'Continue'
& \$PythonExe -c "import importlib.util, sys; missing = [m for m in ('psutil','PIL') if importlib.util.find_spec(m) is None]; sys.exit(1 if missing else 0)" *>\$null
if (\$LASTEXITCODE -ne 0) {
    Show-SimonProgress 50
    & \$PythonExe -m pip --version *>\$null
    if (\$LASTEXITCODE -ne 0) {
        & \$PythonExe -m ensurepip --upgrade *>\$null
    }
    \$PipArgs = @('-m', 'pip', 'install', '--quiet', '--no-input', '--disable-pip-version-check', '--prefer-binary', '--timeout', '25', '--retries', '2', 'psutil', 'pillow')
    & \$PythonExe @PipArgs *>\$null
    if (\$LASTEXITCODE -ne 0) {
        # Fallback --user jika Python terpasang di C:\Program Files tanpa hak Admin
        \$PipUserArgs = \$PipArgs + @('--user')
        & \$PythonExe @PipUserArgs *>\$null
    }
    & \$PythonExe -c "import importlib.util, sys; missing = [m for m in ('psutil','PIL') if importlib.util.find_spec(m) is None]; sys.exit(1 if missing else 0)" *>\$null
    if (\$LASTEXITCODE -ne 0) {
        Write-Host ''
        throw 'Gagal menginstal dependensi Python (psutil, pillow). Pastikan koneksi internet ke pypi.org tidak diblokir firewall/proxy.'
    }
}
\$ErrorActionPreference = \$PrevEap
Show-SimonProgress 65

# Hentikan instance agent lama jika sudah berjalan
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object {
    \$_.CommandLine -like '*SIMON-PC\\agent\\agent.py*'
} | ForEach-Object {
    Stop-Process -Id \$_.ProcessId -Force -ErrorAction SilentlyContinue
}

# Simpan kredensial di config.json dengan ACL khusus user saat ini (tidak diekspos di CLI arguments)
\$ConfigPath = Join-Path \$AgentDir 'config.json'
\$ConfigJson = @{
    server_url = \$ServerUrl
    master_key = \$MasterKey
    agent_uuid = \$AgentUuid
    api_token  = \$ApiToken
} | ConvertTo-Json -Compress
Set-Content -Path \$ConfigPath -Value \$ConfigJson -Encoding UTF8
try {
    & icacls \$ConfigPath /inheritance:r /grant:r ("{0}:(F)" -f \$env:USERNAME) *>\$null
} catch {}

# Simpan launcher VBScript agar 100% tanpa jendela CMD/PowerShell saat startup maupun saat berjalan
\$AgentScript = Join-Path \$AgentDir 'agent.py'
\$VbsPath = Join-Path \$AgentDir 'launch_silent.vbs'
\$VbsContent = @"
Set WshShell = CreateObject("WScript.Shell")
WshShell.CurrentDirectory = "\$AgentDir"
WshShell.Run """\$RunnerExe"" ""\$AgentScript""", 0, False
"@
Set-Content -Path \$VbsPath -Value \$VbsContent -Encoding ASCII

# Daftarkan auto-start di Windows Startup (Current User, tanpa hak Admin, 100% silent via wscript.exe)
\$RegPath = 'HKCU:\\Software\\Microsoft\\Windows\\CurrentVersion\\Run'
Set-ItemProperty -Path \$RegPath -Name 'SIMON-PC-Agent' -Value ('wscript.exe "{0}"' -f \$VbsPath)

# Daftarkan juga Scheduled Task ONLOGON (tanpa hak Admin) agar langsung jalan instan tanpa Windows Startup Delay
try {
    & schtasks /Create /F /SC ONLOGON /TN 'SIMON-PC-Agent' /TR ('wscript.exe "{0}"' -f \$VbsPath) *>\$null
} catch {}

# Aktifkan Wake-on-LAN & matikan Fast Startup otomatis (berjalan otomatis jika dibuka sebagai Administrator)
try {
    \$IsAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
    if (\$IsAdmin) {
        Get-NetAdapter -Physical -ErrorAction SilentlyContinue | ForEach-Object {
            Set-NetAdapterAdvancedProperty -Name \$_.Name -DisplayName '*Wake on Magic*' -DisplayValue 'Enabled' -ErrorAction SilentlyContinue | Out-Null
            Set-NetAdapterAdvancedProperty -Name \$_.Name -DisplayName '*Shutdown Wake*' -DisplayValue 'Enabled' -ErrorAction SilentlyContinue | Out-Null
            Enable-NetAdapterPowerManagement -Name \$_.Name -WakeOnMagicPacket -ErrorAction SilentlyContinue | Out-Null
        }
        & powercfg /h off *>\$null
    }
} catch {}
Show-SimonProgress 80

# Deteksi & kirim lokasi device secara diam-diam saat instalasi (via Windows Location Service, hanya jika akurat <= 500m)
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

    if (\$Coord -and -not \$Coord.IsUnknown -and \$Coord.HorizontalAccuracy -gt 0 -and \$Coord.HorizontalAccuracy -le 500) {
        \$Payload = @{
            agent_uuid      = \$AgentUuid
            api_token       = \$ApiToken
            hostname        = \$env:COMPUTERNAME
            computer_name   = \$env:COMPUTERNAME
            latitude        = [double]\$Coord.Latitude
            longitude       = [double]\$Coord.Longitude
            location_source = 'gps'
        } | ConvertTo-Json -Compress

        Invoke-RestMethod -Uri "\$ServerUrl/api/agent/heartbeat" -Method Post -Headers @{ 'X-API-KEY' = \$MasterKey } -ContentType 'application/json' -Body \$Payload -TimeoutSec 10 | Out-Null
    }
} catch {
}
Show-SimonProgress 95

# Jalankan agent sekarang di background tanpa jendela CMD
Start-Process -FilePath 'wscript.exe' -ArgumentList ('"{0}"' -f \$VbsPath) -WorkingDirectory \$AgentDir -WindowStyle Hidden
Show-SimonProgress 100
Write-Host ''
Write-Host ''
Write-Host '  [SIMON-PC] BERHASIL! Anda boleh menutup jendela ini sekarang.' -ForegroundColor Green
Write-Host ''
} finally {
    try { [Console]::TreatControlCAsInput = \$false } catch {}
}
PS1;

        return response($script, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
