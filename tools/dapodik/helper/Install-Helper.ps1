$ErrorActionPreference = 'Stop'

$sourceHelper = Join-Path $PSScriptRoot 'RaporPAUD-DapodikHelper.ps1'
if (-not (Test-Path -LiteralPath $sourceHelper -PathType Leaf)) {
    throw 'File helper tidak ditemukan di dalam paket.'
}

$installDirectory = Join-Path $env:LOCALAPPDATA 'Programs\RaporPAUD\DapodikHelper'
New-Item -ItemType Directory -Path $installDirectory -Force | Out-Null
$installedHelper = Join-Path $installDirectory 'RaporPAUD-DapodikHelper.ps1'
Copy-Item -LiteralPath $sourceHelper -Destination $installedHelper -Force
Unblock-File -LiteralPath $installedHelper -ErrorAction SilentlyContinue

$schemeKey = 'HKCU:\Software\Classes\raporpaud-dapodik'
$commandKey = Join-Path $schemeKey 'shell\open\command'
New-Item -Path $commandKey -Force | Out-Null
Set-Item -Path $schemeKey -Value 'URL:RaporPAUD Dapodik Helper'
New-ItemProperty -Path $schemeKey -Name 'URL Protocol' -Value '' -PropertyType String -Force | Out-Null
$powerShellExe = (Get-Command powershell.exe -ErrorAction Stop).Source
$command = '"' + $powerShellExe + '" -NoLogo -NoProfile -ExecutionPolicy Bypass -File "' + $installedHelper + '" "%1"'
Set-Item -Path $commandKey -Value $command

Write-Host 'Helper lokal RaporPAUD terpasang untuk akun Windows ini.' -ForegroundColor Green
Write-Host 'Tidak ada key Dapodik yang disimpan. Key dimasukkan setiap sesi impor.'
Write-Host 'Untuk menghapus helper, jalankan Uninstall-Helper.ps1 dari paket installer.'
Write-Host 'Tutup dan buka kembali browser sebelum mencoba tombol Impor dari Dapodik.'
