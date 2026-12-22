[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string] $TrustedOrigin,

    [string] $InnoCompiler = 'ISCC.exe',
    [string] $OutputDirectory = (Join-Path $PSScriptRoot 'dist')
)

$ErrorActionPreference = 'Stop'
$sourceDirectory = Join-Path $PSScriptRoot '..\helper'
$helperSource = Join-Path $sourceDirectory 'RaporPAUD-DapodikHelper.ps1'
$issSource = Join-Path $PSScriptRoot 'RaporPAUD-DapodikHelper.iss'

$originUri = $null
if (-not [Uri]::TryCreate($TrustedOrigin, [UriKind]::Absolute, [ref] $originUri)) {
    throw 'TrustedOrigin harus berupa URL origin yang valid.'
}
if ($originUri.AbsolutePath -ne '/' -or $originUri.Query -or $originUri.Fragment -or $originUri.UserInfo) {
    throw 'TrustedOrigin hanya boleh berisi origin; path, query, fragment, atau kredensial tidak diizinkan.'
}
$isLoopback = $originUri.Host -in @('localhost', '127.0.0.1', '::1')
if ($originUri.Scheme -cne 'https' -and -not ($originUri.Scheme -ceq 'http' -and $isLoopback)) {
    throw 'Origin helper wajib HTTPS; HTTP hanya diizinkan untuk localhost.'
}
if (-not (Test-Path -LiteralPath $helperSource -PathType Leaf) -or -not (Test-Path -LiteralPath $issSource -PathType Leaf)) {
    throw 'Sumber helper atau skrip Inno Setup tidak ditemukan.'
}

$compilerCommand = Get-Command $InnoCompiler -ErrorAction SilentlyContinue
if (-not $compilerCommand) {
    throw 'Inno Setup Compiler (ISCC.exe) tidak ditemukan. Pasang Inno Setup 6 di mesin build tepercaya, lalu ulangi.'
}
$compilerPath = $compilerCommand.Source

$origin = $originUri.GetLeftPart([UriPartial]::Authority).TrimEnd('/')
$originB64 = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($origin))
$tempDirectory = Join-Path ([IO.Path]::GetTempPath()) ('raporpaud-dapodik-' + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $tempDirectory -Force | Out-Null
New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null

try {
    $helper = [IO.File]::ReadAllText($helperSource)
    $placeholder = '__RAPORPAUD_TRUSTED_APP_ORIGIN_B64__'
    if ([regex]::Matches($helper, [regex]::Escape($placeholder)).Count -ne 1) {
        throw 'Template helper harus memiliki tepat satu placeholder origin tepercaya.'
    }
    $helper = $helper.Replace($placeholder, $originB64)
    [IO.File]::WriteAllText((Join-Path $tempDirectory 'RaporPAUD-DapodikHelper.ps1'), $helper, [Text.UTF8Encoding]::new($true))

    foreach ($fileName in @('README-INSTALL.md', 'Uninstall-Helper.ps1')) {
        $filePath = Join-Path $sourceDirectory $fileName
        if (-not (Test-Path -LiteralPath $filePath -PathType Leaf)) { throw "Berkas paket tidak ditemukan: $fileName" }
        Copy-Item -LiteralPath $filePath -Destination $tempDirectory
    }

    $compilerArgs = @(
        "/DPreparedDir=$tempDirectory",
        "/O$((Resolve-Path -LiteralPath $OutputDirectory).Path)",
        $issSource
    )
    & $compilerPath @compilerArgs
    if ($LASTEXITCODE -ne 0) { throw "ISCC gagal dengan exit code $LASTEXITCODE." }

    $installer = Join-Path (Resolve-Path -LiteralPath $OutputDirectory).Path 'RaporPAUD-DapodikHelper-Setup.exe'
    if (-not (Test-Path -LiteralPath $installer -PathType Leaf)) { throw 'ISCC selesai tetapi installer tidak ditemukan.' }
    Write-Host "Installer dibuat: $installer" -ForegroundColor Green
    Write-Host "Origin yang dipin: $origin"
    Write-Warning 'Installer ini belum ditandatangani. Untuk distribusi luas, tanda tangani EXE dengan sertifikat code-signing resmi dan uji pada Windows bersih.'
}
finally {
    Remove-Item -LiteralPath $tempDirectory -Recurse -Force -ErrorAction SilentlyContinue
}
