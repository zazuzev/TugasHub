# Membuat tugas Windows Task Scheduler yang menjalankan "php artisan schedule:run" setiap menit.
# Pemakaian:
#   powershell -ExecutionPolicy Bypass -File .\scripts\register-scheduler-task.ps1 `
#       -Project C:\Projects\tugashub-phase0\tugashub -Php C:\laragon\bin\php\php-8.3.x\php.exe
param(
    [Parameter(Mandatory = $true)][string]$Project,
    [Parameter(Mandatory = $true)][string]$Php,
    [string]$TaskName = 'TugasHub Scheduler',
    [switch]$Force
)
$ErrorActionPreference = 'Stop'

$Project = (Resolve-Path $Project).Path
$Php = (Resolve-Path $Php).Path
if (-not (Test-Path (Join-Path $Project 'artisan'))) { throw 'Bukan root proyek Laravel.' }
if ((Split-Path $Php -Leaf) -ne 'php.exe') { throw 'Parameter -Php harus menunjuk ke php.exe.' }
if ($Project.Contains("'") -or $Php.Contains("'")) { throw "Path tidak boleh mengandung tanda petik tunggal (')." }
& $Php -v | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'php.exe tidak dapat dijalankan.' }

$existing = Get-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
if ($existing -and -not $Force) { throw "Tugas '$TaskName' sudah ada. Tambahkan -Force untuk menggantinya." }
if ($existing) { Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false }

$command = "Set-Location -LiteralPath '$Project'; & '$Php' artisan schedule:run"
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -WindowStyle Hidden -Command `"$command`""
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) `
    -RepetitionInterval (New-TimeSpan -Minutes 1) -RepetitionDuration (New-TimeSpan -Days 3650)
# IgnoreNew: jika proses sebelumnya masih berjalan, instance baru tidak dimulai (anti-duplikat).
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -StartWhenAvailable `
    -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Minutes 5)
$principal = New-ScheduledTaskPrincipal -UserId "$env:USERDOMAIN\$env:USERNAME" -LogonType Interactive

Register-ScheduledTask -TaskName $TaskName -Action $action -Trigger $trigger -Settings $settings -Principal $principal | Out-Null

Write-Host "Tugas '$TaskName' dibuat. Berjalan tiap menit selama Anda login."
Write-Host "Uji sekarang : Start-ScheduledTask -TaskName '$TaskName'"
Write-Host "Cek status   : Get-ScheduledTaskInfo -TaskName '$TaskName'"
Write-Host "Hapus        : Unregister-ScheduledTask -TaskName '$TaskName' -Confirm:`$false"
