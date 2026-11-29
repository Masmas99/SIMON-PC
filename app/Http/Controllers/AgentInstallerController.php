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
& \$PythonExe -c "import psutil, PIL, pyautogui" 2>\$null
if (\$LASTEXITCODE -ne 0) {
    Write-Host '[SIMON-PC] Menginstall dependensi (psutil, pillow, pyautogui)...' -ForegroundColor Yellow
    & \$PythonExe -m pip install --quiet -r (Join-Path \$AgentDir 'requirements.txt')
}

# Hentikan instance agent lama jika sudah berjalan
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object {
    \$_.CommandLine -like '*SIMON-PC\\agent\\agent.py*'
} | ForEach-Object {
    Stop-Process -Id \$_.ProcessId -Force -ErrorAction SilentlyContinue
}

# Simpan launcher VBScript agar benar-benar berjalan tanpa jendela CMD saat startup
\$AgentScript = Join-Path \$AgentDir 'agent.py'
\$ArgsLine = '"{0}" "{1}" "{2}" "{3}" "{4}"' -f \$AgentScript, \$ServerUrl, \$MasterKey, \$AgentUuid, \$ApiToken
\$RunCmd = '"{0}" {1}' -f \$RunnerExe, \$ArgsLine

# Daftarkan auto-start di Windows Startup (Current User, tanpa perlu hak Admin)
\$RegPath = 'HKCU:\\Software\\Microsoft\\Windows\\CurrentVersion\\Run'
Set-ItemProperty -Path \$RegPath -Name 'SIMON-PC-Agent' -Value \$RunCmd

# Jalankan agent sekarang di background (tanpa jendela CMD)
Start-Process -FilePath \$RunnerExe -ArgumentList \$ArgsLine -WorkingDirectory \$AgentDir -WindowStyle Hidden

Write-Host ''
Write-Host '[SIMON-PC] BERHASIL! Agent sudah tertanam di background dan otomatis aktif saat Windows menyala.' -ForegroundColor Green
Write-Host '[SIMON-PC] Anda boleh menutup jendela PowerShell ini sekarang.' -ForegroundColor Green
PS1;

        return response($script, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
