<#
.SYNOPSIS
Creates a Windows Scheduled Task to run the EDMMS agent in the interactive user session.

.DESCRIPTION
This script registers a scheduled task that starts the Python agent when the current user logs on.
The task is configured with "Run only when user is logged on" so the agent can capture screenshots.

.NOTES
Run this script as the Windows user who should own the task, ideally the user that signs in to the desktop.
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
$arguments = '"{0}" "{1}" "{2}" "{3}" "{4}"' -f $AgentScript, $ServerUrl, $MasterKey, $AgentUuid, $ApiToken

Write-Host "Creating scheduled task '$TaskName' for user $env:USERNAME"
Write-Host "Python: $PythonPath"
Write-Host "Agent script: $AgentScript"
Write-Host "Working directory: $agentDirectory"
Write-Host "Arguments: $arguments"

$action = New-ScheduledTaskAction -Execute $PythonPath -Argument $arguments -WorkingDirectory $agentDirectory
$trigger = New-ScheduledTaskTrigger -AtLogOn
$settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable -Hidden:$false
$principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME -LogonType Interactive
$task = New-ScheduledTask -Action $action -Trigger $trigger -Settings $settings -Principal $principal

if (Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue) {
    Write-Host "A task named '$TaskName' already exists. Replacing it."
    Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false
}

Register-ScheduledTask -TaskName $TaskName -InputObject $task
Write-Host "Scheduled task '$TaskName' has been created." -ForegroundColor Green
Write-Host "Open Task Scheduler and verify the task is set to 'Run only when user is logged on'."
Write-Host "Then sign out and sign in again, or run the task manually to start the agent."