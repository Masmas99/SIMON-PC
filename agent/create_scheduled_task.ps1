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
    [string]$TaskName = 'EDMMS Agent',
    [string]$PythonPath = 'C:\Python314\python.exe',
    [string]$AgentScript = 'C:\laragon\www\ruls\agent\agent.py',
    [string]$ServerUrl = 'http://localhost:8000',
    [string]$MasterKey = 'b699b63319cb4e118bbc4794acfe51f992a235b8',
    [string]$AgentUuid = '30d0b7ad-c386-46ad-8baa-cd39b1378de6',
    [string]$ApiToken = 'dc1ca7013764a770263b922392f90a9749fa6d7d'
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