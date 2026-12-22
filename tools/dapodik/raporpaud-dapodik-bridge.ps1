[CmdletBinding()]
param(
    [switch] $Export,
    [string] $BaseUrl = 'http://localhost:5774',
    [string] $OutputDirectory = (Join-Path $env:LOCALAPPDATA 'RaporPAUD\DapodikExport')
)

$ErrorActionPreference = 'Stop'

function ConvertFrom-SecureInput {
    param([Parameter(Mandatory = $true)][Security.SecureString] $SecureValue)

    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($SecureValue)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
    }
    finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
    }
}

function Get-DapodikRows {
    param(
        [Parameter(Mandatory = $true)] $Response,
        [Parameter(Mandatory = $true)][string] $Endpoint
    )

    if ($null -eq $Response) {
        throw "Respons Web Service untuk $Endpoint kosong."
    }

    if ($Response -is [System.Array]) {
        return $Response
    }

    $rowsProperty = $Response.PSObject.Properties['rows']
    if ($null -ne $rowsProperty) {
        return $rowsProperty.Value
    }

    $dataProperty = $Response.PSObject.Properties['data']
    if ($null -ne $dataProperty) {
        $nestedRows = $dataProperty.Value.PSObject.Properties['rows']
        if ($null -ne $nestedRows) {
            return $nestedRows.Value
        }
        if ($dataProperty.Value -is [System.Array]) {
            return $dataProperty.Value
        }
    }

    throw "Format respons Web Service $Endpoint tidak dikenali. Tidak ada isi respons yang ditampilkan atau disimpan."
}

function Invoke-DapodikGet {
    param(
        [Parameter(Mandatory = $true)][string] $Endpoint,
        [Parameter(Mandatory = $true)][string] $Npsn,
        [Parameter(Mandatory = $true)][hashtable] $Headers
    )

    $escapedNpsn = [Uri]::EscapeDataString($Npsn)
    $uri = ($BaseUrl.TrimEnd('/') + '/WebService/' + $Endpoint + '?npsn=' + $escapedNpsn)

    try {
        return Invoke-RestMethod -Method Get -Uri $uri -Headers $Headers -TimeoutSec 45
    }
    catch {
        throw "Gagal menghubungi Web Service Dapodik pada endpoint $Endpoint. Periksa Dapodik aktif, NPSN, token lokal, dan izin IP Web Service. Rincian respons tidak ditampilkan agar data tidak bocor."
    }
}

function Get-FieldValue {
    param(
        [Parameter(Mandatory = $true)] $Row,
        [Parameter(Mandatory = $true)][string[]] $Names
    )

    foreach ($name in $Names) {
        $property = $Row.PSObject.Properties[$name]
        if ($null -eq $property -or $null -eq $property.Value) {
            continue
        }

        $value = $property.Value
        if ($value -is [string] -or $value -is [ValueType]) {
            $text = [string] $value
            if (-not [string]::IsNullOrWhiteSpace($text)) {
                return $text.Trim()
            }
            continue
        }

        foreach ($nestedName in @('nama', 'name', 'label')) {
            $nestedProperty = $value.PSObject.Properties[$nestedName]
            if ($null -ne $nestedProperty -and -not [string]::IsNullOrWhiteSpace([string] $nestedProperty.Value)) {
                return ([string] $nestedProperty.Value).Trim()
            }
        }
    }

    return ''
}

function Convert-Gender {
    param([string] $Value)

    $normalized = if ($null -eq $Value) { '' } else { $Value.Trim().ToLowerInvariant() }
    switch -Regex ($normalized) {
        '^(l|laki-laki|laki laki|male)$' { return 'L' }
        '^(p|perempuan|female)$' { return 'P' }
        default { return '' }
    }
}

function Convert-DateForCsv {
    param([string] $Value)

    if ([string]::IsNullOrWhiteSpace($Value)) {
        return ''
    }

    $parsed = [DateTime]::MinValue
    $culture = [Globalization.CultureInfo]::InvariantCulture
    $styles = [Globalization.DateTimeStyles]::AssumeLocal
    if ([DateTime]::TryParse($Value, $culture, $styles, [ref] $parsed)) {
        return $parsed.ToString('yyyy-MM-dd', $culture)
    }

    return ''
}

function Get-SchemaNames {
    param($Rows)

    if ($Rows.Count -gt 0 -and $null -ne $Rows[0]) {
        return @($Rows[0].PSObject.Properties.Name | Sort-Object -Unique)
    }
    return @()
}

Write-Host 'RaporPAUD - konektor lokal Web Service Dapodik' -ForegroundColor Cyan
Write-Host 'Mode: uji koneksi saja. Data pribadi tidak akan ditampilkan atau dikirim ke VPS.'
Write-Host "Alamat Dapodik: $BaseUrl"

$npsn = (Read-Host 'NPSN sekolah (8 digit)').Trim()
if ($npsn -notmatch '^\d{8}$') {
    throw 'NPSN harus berupa 8 digit angka.'
}

$secureToken = Read-Host 'Token Web Service Dapodik (input tersembunyi)' -AsSecureString
$token = ConvertFrom-SecureInput -SecureValue $secureToken
$headers = @{
    Authorization = 'Bearer ' + $token
    Accept = 'application/json'
}

try {
    $schoolResponse = Invoke-DapodikGet -Endpoint 'getSekolah' -Npsn $npsn -Headers $headers
    $schoolRows = @(Get-DapodikRows -Response $schoolResponse -Endpoint 'getSekolah')
    if ($schoolRows.Count -lt 1) {
        throw 'Koneksi HTTP berhasil, tetapi Web Service tidak mengembalikan data sekolah. Periksa NPSN dan izin token.'
    }

    Write-Host "Tes Web Service berhasil. Baris data sekolah: $($schoolRows.Count)" -ForegroundColor Green
    Write-Host ('Field sekolah yang tersedia: ' + ((Get-SchemaNames -Rows $schoolRows) -join ', '))

    if (-not $Export) {
        Write-Host ''
        Write-Host 'Belum ada data murid/kelas yang diambil. Untuk membuat CSV lokal setelah pratinjau ini, jalankan ulang dengan parameter -Export.' -ForegroundColor Yellow
        return
    }

    Write-Host ''
    Write-Warning 'Mode ekspor mengambil data murid dan rombel ke memori PC ini, lalu hanya menulis kolom yang diizinkan ke CSV lokal. Tidak ada data yang dikirim ke internet/VPS.'
    $consent = Read-Host 'Ketik EXPORT untuk menyetujui pembuatan CSV berisi data pribadi minimum di PC ini'
    if ($consent -cne 'EXPORT') {
        Write-Host 'Dibatalkan. Tidak ada file ekspor dibuat.' -ForegroundColor Yellow
        return
    }

    $studentResponse = Invoke-DapodikGet -Endpoint 'getPesertaDidik' -Npsn $npsn -Headers $headers
    $classResponse = Invoke-DapodikGet -Endpoint 'getRombonganBelajar' -Npsn $npsn -Headers $headers
    $studentRows = @(Get-DapodikRows -Response $studentResponse -Endpoint 'getPesertaDidik')
    $classRows = @(Get-DapodikRows -Response $classResponse -Endpoint 'getRombonganBelajar')

    $studentsForCsv = @()
    $skippedWithoutRequiredIdentity = 0
    $rowsWithName = 0
    $rowsWithDapodikId = 0
    $rowsWithNipd = 0
    $rowsWithNisn = 0
    foreach ($row in $studentRows) {
        $fullName = Get-FieldValue -Row $row -Names @('nama', 'nama_pd', 'nama_peserta_didik', 'namaPesertaDidik')
        $nis = Get-FieldValue -Row $row -Names @('nis', 'nipd', 'nomor_induk', 'no_induk')
        $nisn = Get-FieldValue -Row $row -Names @('nisn', 'nomor_induk_siswa_nasional')
        $dapodikId = Get-FieldValue -Row $row -Names @('peserta_didik_id', 'pesertaDidikId')
        if (-not [string]::IsNullOrWhiteSpace($fullName)) { $rowsWithName++ }
        if (-not [string]::IsNullOrWhiteSpace($dapodikId)) { $rowsWithDapodikId++ }
        if (-not [string]::IsNullOrWhiteSpace($nis)) { $rowsWithNipd++ }
        if (-not [string]::IsNullOrWhiteSpace($nisn)) { $rowsWithNisn++ }

        if ([string]::IsNullOrWhiteSpace($fullName) -or [string]::IsNullOrWhiteSpace($dapodikId)) {
            # RaporPAUD hanya bisa mencocokkan murid secara aman memakai ID Dapodik.
            $skippedWithoutRequiredIdentity++
            continue
        }

        $birthDate = Get-FieldValue -Row $row -Names @('tanggal_lahir', 'tgl_lahir', 'tanggalLahir')
        $className = Get-FieldValue -Row $row -Names @('nama_rombel', 'namaRombel', 'rombongan_belajar', 'nama_kelas', 'kelas')
        $rombelId = Get-FieldValue -Row $row -Names @('rombongan_belajar_id', 'rombonganBelajarId')
        $studentsForCsv += [pscustomobject]@{
            'NPSN Dapodik' = $npsn
            'ID Dapodik' = $dapodikId
            'ID Rombel Dapodik' = $rombelId
            'Nama Lengkap' = $fullName
            'Nama Panggilan' = ''
            'Jenis Kelamin (L/P)' = Convert-Gender -Value (Get-FieldValue -Row $row -Names @('jenis_kelamin', 'jk', 'gender'))
            'NIS' = $nis
            'NISN' = $nisn
            'Tempat Lahir' = Get-FieldValue -Row $row -Names @('tempat_lahir', 'tempatLahir')
            'Tanggal Lahir' = Convert-DateForCsv -Value $birthDate
            'Kelompok Kelas' = $className
        }
    }

    $classesForCsv = @()
    $skippedClassesWithoutRequiredIdentity = 0
    foreach ($row in $classRows) {
        $name = Get-FieldValue -Row $row -Names @('nama', 'nama_rombel', 'namaRombel', 'nama_rombel_dapodik')
        $classDapodikId = Get-FieldValue -Row $row -Names @('rombongan_belajar_id', 'rombonganBelajarId')
        if ([string]::IsNullOrWhiteSpace($name) -or [string]::IsNullOrWhiteSpace($classDapodikId)) {
            $skippedClassesWithoutRequiredIdentity++
            continue
        }
        $classesForCsv += [pscustomobject]@{
            'NPSN Dapodik' = $npsn
            'ID Rombel Dapodik' = $classDapodikId
            'Nama Kelompok Kelas' = $name
            'Tingkat' = Get-FieldValue -Row $row -Names @('tingkat_pendidikan_id_str', 'tingkat', 'level', 'tingkat_pendidikan_id')
            'Semester ID' = Get-FieldValue -Row $row -Names @('semester_id', 'semesterId')
        }
    }

    Write-Host "Baris murid dari API: $($studentRows.Count)"
    Write-Host "Baris dengan nama terbaca: $rowsWithName"
    Write-Host "Baris dengan ID Dapodik: $rowsWithDapodikId"
    Write-Host "Baris dengan NIPD/NIS: $rowsWithNipd"
    Write-Host "Baris dengan NISN: $rowsWithNisn"
    Write-Host "Murid diterima untuk pratinjau CSV: $($studentsForCsv.Count)"
    Write-Host "Rombel diterima untuk CSV (nama dan ID Dapodik terbaca): $($classesForCsv.Count)"
    Write-Host "Rombel dilewati (nama atau ID rombel Dapodik kosong): $skippedClassesWithoutRequiredIdentity"
    Write-Host "Baris murid dilewati (nama atau ID Dapodik kosong): $skippedWithoutRequiredIdentity"
    Write-Host ('Field murid yang tersedia: ' + ((Get-SchemaNames -Rows $studentRows) -join ', '))
    Write-Host ('Field rombel yang tersedia: ' + ((Get-SchemaNames -Rows $classRows) -join ', '))

    if ($studentsForCsv.Count -eq 0) {
        throw 'Tidak ada baris murid dengan nama dan ID Dapodik terbaca. Tidak ada CSV dibuat; field API mungkin berbeda dari alias konektor ini.'
    }

    New-Item -ItemType Directory -Path $OutputDirectory -Force | Out-Null
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $studentFile = Join-Path $OutputDirectory "dapodik-students-$stamp.csv"
    $classFile = Join-Path $OutputDirectory "dapodik-class-groups-$stamp.csv"

    $studentsForCsv | Export-Csv -LiteralPath $studentFile -NoTypeInformation -Encoding UTF8
    if ($classesForCsv.Count -gt 0) {
        # Jangan deduplikasi berdasarkan nama: dua rombel berbeda bisa memiliki nama sama.
        $classesForCsv | Export-Csv -LiteralPath $classFile -NoTypeInformation -Encoding UTF8
    }

    Write-Host ''
    Write-Host 'Ekspor lokal selesai:' -ForegroundColor Green
    Write-Host "Murid: $studentFile"
    if ($classesForCsv.Count -gt 0) {
        Write-Host "Rombel: $classFile"
    }
    Write-Host 'CSV berisi NPSN sumber dan allowlist data minimum. Murid hanya diekspor jika nama dan ID Dapodik terbaca; rombel hanya jika nama dan ID rombel terbaca.'
    Write-Host 'Jangan unggah CSV ke chat. Tinjau lokal, lalu impor melalui /app hanya setelah mapping kelas diperiksa.'
}
finally {
    $headers = $null
    $token = $null
    $secureToken = $null
    [GC]::Collect()
}
