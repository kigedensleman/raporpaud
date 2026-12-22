$ErrorActionPreference = 'Stop'

$schemeKey = 'HKCU:\Software\Classes\raporpaud-dapodik'
if (Test-Path -LiteralPath $schemeKey) {
    Remove-Item -LiteralPath $schemeKey -Recurse -Force
}

$installDirectory = Join-Path $env:LOCALAPPDATA 'Programs\RaporPAUD\DapodikHelper'
if (Test-Path -LiteralPath $installDirectory) {
    Remove-Item -LiteralPath $installDirectory -Recurse -Force
}

Write-Host 'Helper RaporPAUD sudah dihapus untuk akun Windows ini.' -ForegroundColor Green
