<#
.SYNOPSIS
Creates a Windows Scheduled Task to run the SIMON-PC agent in the interactive user session.

.DESCRIPTION
Stores credentials in a user-scoped ACL config.json file (never via CLI arguments)
and registers a scheduled task that starts the Python agent when the current user logs on.
#>

param(
    [string]$TaskName = 'SIMON-PC Agent',
    [string]$PythonPath = 'pythonw',
    [string]$AgentScript = 'C:\SIMON-PC\agent\agent.py',
    [Parameter(Mandatory = $true)][string]$ServerUrl,
    [Parameter(Mandatory = $true)][string]$MasterKey,
    [Parameter(Mandatory = $true)][string]$AgentUuid,
    [Parameter(Mandatory = $true)][string]$ApiToken
)

$agentDirectory = Split-Path -Path $AgentScript -Parent
if (-not (Test-Path $agentDirectory)) {
    New-Item -ItemType Directory -Force -Path $agentDirectory | Out-Null
}

$configPath = Join-Path $agentDirectory 'config.json'
$configJson = @{
    server_url = $ServerUrl
    master_key = $MasterKey
    agent_uuid = $AgentUuid
    api_token  = $ApiToken
} | ConvertTo-Json -Compress
Set-Content -Path $configPath -Value $configJson -Encoding UTF8
try {
    & icacls $configPath /inheritance:r /grant:r ("{0}:(F)" -f $env:USERNAME) *>$null
} catch {}

$arguments = '"{0}"' -f $AgentScript

Write-Host "Creating scheduled task '$TaskName' for user $env:USERNAME"
Write-Host "Python: $PythonPath"
Write-Host "Agent script: $AgentScript"
Write-Host "Working directory: $agentDirectory"

$action = New-ScheduledTaskAction -Execute $PythonPath -Argument $arguments -WorkingDirectory $agentDirectory
$trigger = New-ScheduledTaskTrigger -AtLogOn
$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -Hidden:$true
$principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME -LogonType Interactive
$task = New-ScheduledTask -Action $action -Trigger $trigger -Settings $settings -Principal $principal

if (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue) {
    Write-Host "A task named '$TaskName' already exists. Replacing it."
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
}

Register-ScheduledTask -TaskName $TaskName -InputObject $task
Write-Host "Scheduled task '$TaskName' has been created securely." -ForegroundColor Green
