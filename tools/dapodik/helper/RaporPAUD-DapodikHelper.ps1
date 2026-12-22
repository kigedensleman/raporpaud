[CmdletBinding()]
param(
    [Parameter(Mandatory = $true, Position = 0)]
    [string] $LaunchUri
)

$ErrorActionPreference = 'Stop'
$trustedAppOriginB64 = '__RAPORPAUD_TRUSTED_APP_ORIGIN_B64__'
$trustedAppOrigin = if ($trustedAppOriginB64.StartsWith('__RAPORPAUD_TRUSTED_')) {
    ''
} else {
    [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String($trustedAppOriginB64))
}
$secureToken = $null
$dapodikToken = $null
$httpClient = $null
$form = $null

function Get-LaunchParameters {
    param(
        [Parameter(Mandatory = $true)][string] $Value,
        [Parameter(Mandatory = $true)][string] $TrustedAppOrigin
    )

    $uri = $null
    if (-not [Uri]::TryCreate($Value, [UriKind]::Absolute, [ref] $uri) -or $uri.Scheme -cne 'raporpaud-dapodik') {
        throw 'Tautan helper tidak valid. Mulai ulang dari menu Impor Dapodik di aplikasi.'
    }

    $values = @{}
    foreach ($part in $uri.Query.TrimStart('?').Split('&')) {
        if (-not $part) { continue }
        $pair = $part.Split('=', 2)
        $key = [Uri]::UnescapeDataString(($pair[0] -replace '\+', ' '))
        $valuePart = if ($pair.Count -gt 1) { $pair[1] } else { '' }
        $values[$key] = [Uri]::UnescapeDataString(($valuePart -replace '\+', ' '))
    }

    foreach ($required in @('app_url', 'session_id', 'secret', 'npsn', 'datasets', 'return_url')) {
        if ([string]::IsNullOrWhiteSpace([string] $values[$required])) {
            throw "Parameter sesi helper tidak lengkap: $required. Mulai ulang dari aplikasi."
        }
    }

    if ($values.session_id -notmatch '^[0-9a-fA-F-]{36}$' -or $values.secret -notmatch '^[0-9a-fA-F]{64}$' -or $values.npsn -notmatch '^\d{8}$') {
        throw 'Format sesi helper tidak valid.'
    }

    $appUri = $null
    $returnUri = $null
    $trustedUri = $null
    if (-not [Uri]::TryCreate($TrustedAppOrigin, [UriKind]::Absolute, [ref] $trustedUri) -or
        -not [Uri]::TryCreate($values.app_url, [UriKind]::Absolute, [ref] $appUri) -or
        -not [Uri]::TryCreate($values.return_url, [UriKind]::Absolute, [ref] $returnUri)) {
        throw 'Alamat aplikasi pada sesi helper tidak valid.'
    }
    if ($trustedUri.Scheme -cne 'https' -and $trustedUri.Host -notin @('localhost', '127.0.0.1', '::1')) {
        throw 'Paket helper memiliki origin tepercaya yang tidak aman.'
    }

    $trustedOrigin = $trustedUri.GetLeftPart([UriPartial]::Authority)
    $appOrigin = $appUri.GetLeftPart([UriPartial]::Authority)
    $returnOrigin = $returnUri.GetLeftPart([UriPartial]::Authority)
    if ($appOrigin -cne $trustedOrigin) {
        throw 'Tautan ini bukan berasal dari situs RaporPAUD yang dipercaya oleh paket helper. Unduh helper dari situs RaporPAUD yang benar.'
    }
    if ($returnOrigin -cne $trustedOrigin) {
        throw 'Alamat pratinjau tidak cocok dengan situs RaporPAUD tepercaya.'
    }

    $datasets = @($values.datasets.Split(',') | ForEach-Object { $_.Trim() } | Where-Object { $_ } | Select-Object -Unique)
    if ($datasets.Count -lt 1 -or ($datasets | Where-Object { $_ -notin @('classes', 'students', 'school', 'teachers') }).Count -gt 0) {
        throw 'Jenis data dalam sesi helper tidak dikenal.'
    }
    if ('students' -in $datasets -and 'classes' -notin $datasets) {
        throw 'Impor murid memerlukan data rombel untuk pemetaan.'
    }

    return [pscustomobject]@{
        AppUrl = $appUri.AbsoluteUri.TrimEnd('/')
        SessionId = $values.session_id
        Secret = $values.secret
        Npsn = $values.npsn
        Datasets = $datasets
        ReturnUrl = $returnUri.AbsoluteUri
    }
}

function Get-DapodikRows {
    param(
        [Parameter(Mandatory = $true)] $Response,
        [Parameter(Mandatory = $true)][string] $Endpoint
    )

    if ($null -eq $Response) { throw "Respons $Endpoint kosong." }
    if ($Response -is [System.Array]) { return $Response }

    $rowsProperty = $Response.PSObject.Properties['rows']
    if ($null -ne $rowsProperty) { return @($rowsProperty.Value) }

    $dataProperty = $Response.PSObject.Properties['data']
    if ($null -ne $dataProperty) {
        $nestedRows = $dataProperty.Value.PSObject.Properties['rows']
        if ($null -ne $nestedRows) { return @($nestedRows.Value) }
        if ($dataProperty.Value -is [System.Array]) { return $dataProperty.Value }
    }

    throw "Format respons $Endpoint tidak dikenali. Isi respons tidak ditampilkan."
}

function Get-FieldValue {
    param($Row, [string[]] $Names)

    foreach ($name in $Names) {
        $property = $Row.PSObject.Properties[$name]
        if ($null -ne $property -and $null -ne $property.Value) {
            $value = [string] $property.Value
            if (-not [string]::IsNullOrWhiteSpace($value)) { return $value.Trim() }
        }
    }
    return ''
}

function Invoke-DapodikGet {
    param(
        [Parameter(Mandatory = $true)][string] $BaseUrl,
        [Parameter(Mandatory = $true)][string] $Endpoint,
        [Parameter(Mandatory = $true)][string] $Npsn,
        [Parameter(Mandatory = $true)][hashtable] $Headers
    )

    $escapedNpsn = [Uri]::EscapeDataString($Npsn)
    $uri = $BaseUrl.TrimEnd('/') + '/WebService/' + $Endpoint + '?npsn=' + $escapedNpsn
    try {
        return Invoke-RestMethod -Method Get -Uri $uri -Headers $Headers -TimeoutSec 30
    }
    catch {
        throw "Gagal menghubungi Web Service Dapodik pada $Endpoint. Periksa Dapodik, alamat lokal, NPSN, token, dan izin IP. Rincian respons disembunyikan."
    }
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
    if ([string]::IsNullOrWhiteSpace($Value)) { return '' }
    $parsed = [DateTime]::MinValue
    if ([DateTime]::TryParse($Value, [Globalization.CultureInfo]::InvariantCulture, [Globalization.DateTimeStyles]::AssumeLocal, [ref] $parsed)) {
        return $parsed.ToString('yyyy-MM-dd', [Globalization.CultureInfo]::InvariantCulture)
    }
    return ''
}

function Convert-RowsToUtf8Csv {
    param([object[]] $Rows, [string[]] $Headers)

    if ($Rows.Count -gt 0) {
        $text = ($Rows | ConvertTo-Csv -NoTypeInformation) -join "`r`n"
    }
    else {
        $quotedHeaders = $Headers | ForEach-Object { '"' + ($_ -replace '"', '""') + '"' }
        $text = $quotedHeaders -join ','
    }

    return (New-Object System.Text.UTF8Encoding($true)).GetBytes($text + "`r`n")
}

try {
    $launch = Get-LaunchParameters -Value $LaunchUri -TrustedAppOrigin $trustedAppOrigin
    Write-Host 'RaporPAUD - helper lokal Dapodik' -ForegroundColor Cyan
    Write-Host "NPSN tenant: $($launch.Npsn)"
    Write-Host "Data dipilih: $($launch.Datasets -join ', ')"
    Write-Host 'Key Web Service hanya dipakai pada PC ini; helper tidak menyimpan atau mengirim key ke RaporPAUD.'

    $defaultBaseUrl = 'http://localhost:5774'
    $baseUrlInput = Read-Host "Alamat Web Service Dapodik [$defaultBaseUrl] (gunakan alamat lokal/Tailscale yang sudah diizinkan)"
    $baseUrl = if ([string]::IsNullOrWhiteSpace($baseUrlInput)) { $defaultBaseUrl } else { $baseUrlInput.Trim().TrimEnd('/') }
    $baseUri = $null
    if (-not [Uri]::TryCreate($baseUrl, [UriKind]::Absolute, [ref] $baseUri) -or $baseUri.Scheme -notin @('http', 'https')) {
        throw 'Alamat Web Service harus berupa URL http/https yang valid.'
    }

    $secureToken = Read-Host 'Token Web Service Dapodik (input tersembunyi)' -AsSecureString
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureToken)
    try { $dapodikToken = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }

    $dapodikHeaders = @{ Authorization = 'Bearer ' + $dapodikToken; Accept = 'application/json' }
    $schoolRows = @(Get-DapodikRows -Response (Invoke-DapodikGet -BaseUrl $baseUrl -Endpoint 'getSekolah' -Npsn $launch.Npsn -Headers $dapodikHeaders) -Endpoint 'getSekolah')
    if ($schoolRows.Count -ne 1) { throw 'getSekolah harus mengembalikan tepat satu lembaga.' }
    $actualNpsn = Get-FieldValue -Row $schoolRows[0] -Names @('npsn', 'NPSN')
    if ([string]::IsNullOrWhiteSpace($actualNpsn) -or $actualNpsn -cne $launch.Npsn) {
        throw 'NPSN hasil getSekolah tidak cocok dengan tenant aplikasi. Tidak ada data murid/rombel yang diambil.'
    }

    Write-Host 'NPSN sumber terverifikasi. Belum ada data murid atau rombel yang diambil.' -ForegroundColor Green
    $consent = Read-Host 'Ketik EXPORT untuk mengambil data terpilih dan mengirimkannya ke pratinjau RaporPAUD'
    if ($consent -cne 'EXPORT') { Write-Host 'Dibatalkan. Tidak ada data yang diambil.' -ForegroundColor Yellow; exit 0 }

    $classRows = @()
    $classesForCsv = @()
    if ('classes' -in $launch.Datasets) {
        $classRows = @(Get-DapodikRows -Response (Invoke-DapodikGet -BaseUrl $baseUrl -Endpoint 'getRombonganBelajar' -Npsn $launch.Npsn -Headers $dapodikHeaders) -Endpoint 'getRombonganBelajar')
        foreach ($row in $classRows) {
            $name = Get-FieldValue -Row $row -Names @('nama', 'nama_rombel', 'namaRombel', 'nama_rombel_dapodik')
            $classId = Get-FieldValue -Row $row -Names @('rombongan_belajar_id', 'rombonganBelajarId')
            if (-not $name -or -not $classId) { continue }
            $classesForCsv += [pscustomobject]@{
                'NPSN Dapodik' = $launch.Npsn
                'ID Rombel Dapodik' = $classId
                'Nama Kelompok Kelas' = $name
                'Tingkat' = Get-FieldValue -Row $row -Names @('tingkat_pendidikan_id_str', 'tingkat', 'level', 'tingkat_pendidikan_id')
                'Semester ID' = Get-FieldValue -Row $row -Names @('semester_id', 'semesterId')
                'ID Guru Dapodik' = Get-FieldValue -Row $row -Names @('ptk_id', 'ptkId', 'id_ptk', 'guru_id')
            }
        }
    }

    $schoolForCsv = @()
    if ('school' -in $launch.Datasets) {
        $schoolForCsv = @([pscustomobject]@{
            'NPSN Dapodik' = $launch.Npsn
            'Nama Sekolah' = Get-FieldValue -Row $schoolRows[0] -Names @('nama', 'nama_sekolah', 'namaSekolah', 'nama_satuan_pendidikan')
            'Alamat Sekolah' = Get-FieldValue -Row $schoolRows[0] -Names @('alamat', 'alamat_jalan', 'alamatSekolah')
            'Telepon Sekolah' = Get-FieldValue -Row $schoolRows[0] -Names @('nomor_telepon', 'telepon', 'no_telepon', 'telephone')
            'Nama Pimpinan' = Get-FieldValue -Row $schoolRows[0] -Names @('nama_kepala_sekolah', 'namaKepalaSekolah', 'nama_kepsek')
        })
    }

    $teachersForCsv = @()
    if ('teachers' -in $launch.Datasets) {
        $teacherRows = @(Get-DapodikRows -Response (Invoke-DapodikGet -BaseUrl $baseUrl -Endpoint 'getPTK' -Npsn $launch.Npsn -Headers $dapodikHeaders) -Endpoint 'getPTK')
        foreach ($row in $teacherRows) {
            $teacherId = Get-FieldValue -Row $row -Names @('ptk_id', 'gtk_id', 'guru_id', 'ptkId', 'gtkId')
            $teacherName = Get-FieldValue -Row $row -Names @('nama', 'nama_ptk', 'nama_gtk', 'nama_guru', 'namaPTK')
            if (-not $teacherId -or -not $teacherName) { continue }
            $teachersForCsv += [pscustomobject]@{
                'NPSN Dapodik' = $launch.Npsn
                'ID PTK Dapodik' = $teacherId
                'Nama Guru' = $teacherName
            }
        }
    }

    $studentsForCsv = @()
    if ('students' -in $launch.Datasets) {
        $studentRows = @(Get-DapodikRows -Response (Invoke-DapodikGet -BaseUrl $baseUrl -Endpoint 'getPesertaDidik' -Npsn $launch.Npsn -Headers $dapodikHeaders) -Endpoint 'getPesertaDidik')
        foreach ($row in $studentRows) {
            $fullName = Get-FieldValue -Row $row -Names @('nama', 'nama_pd', 'nama_peserta_didik', 'namaPesertaDidik')
            $dapodikId = Get-FieldValue -Row $row -Names @('peserta_didik_id', 'pesertaDidikId')
            if (-not $fullName -or -not $dapodikId) { continue }
            $birthDate = Get-FieldValue -Row $row -Names @('tanggal_lahir', 'tgl_lahir', 'tanggalLahir')
            $studentsForCsv += [pscustomobject]@{
                'NPSN Dapodik' = $launch.Npsn
                'ID Dapodik' = $dapodikId
                'ID Rombel Dapodik' = Get-FieldValue -Row $row -Names @('rombongan_belajar_id', 'rombonganBelajarId')
                'Nama Lengkap' = $fullName
                'Nama Panggilan' = ''
                'Jenis Kelamin (L/P)' = Convert-Gender -Value (Get-FieldValue -Row $row -Names @('jenis_kelamin', 'jk', 'gender'))
                'NIS' = Get-FieldValue -Row $row -Names @('nis', 'nipd', 'nomor_induk', 'no_induk')
                'NISN' = Get-FieldValue -Row $row -Names @('nisn', 'nomor_induk_siswa_nasional')
                'Tempat Lahir' = Get-FieldValue -Row $row -Names @('tempat_lahir', 'tempatLahir')
                'Tanggal Lahir' = Convert-DateForCsv -Value $birthDate
                'Kelompok Kelas' = Get-FieldValue -Row $row -Names @('nama_rombel', 'namaRombel', 'rombongan_belajar', 'nama_kelas', 'kelas')
            }
        }
    }

    if ($classesForCsv.Count -gt 5000 -or $studentsForCsv.Count -gt 5000 -or $teachersForCsv.Count -gt 5000) { throw 'Batas helper adalah 5.000 baris per jenis data.' }
    Write-Host "Rombel siap: $($classesForCsv.Count)"
    Write-Host "Murid siap: $($studentsForCsv.Count)"
    Write-Host "Guru/PTK siap: $($teachersForCsv.Count)"
    Write-Host "Profil sekolah: $(if ($schoolForCsv.Count) { 'dipilih untuk pratinjau' } else { 'tidak dipilih' })"
    Write-Host 'Detail pribadi tidak ditampilkan di konsol.'

    $classHeaders = @('NPSN Dapodik', 'ID Rombel Dapodik', 'Nama Kelompok Kelas', 'Tingkat', 'Semester ID', 'ID Guru Dapodik')
    $studentHeaders = @('NPSN Dapodik', 'ID Dapodik', 'ID Rombel Dapodik', 'Nama Lengkap', 'Jenis Kelamin (L/P)', 'NIS', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'Kelompok Kelas')
    $schoolHeaders = @('NPSN Dapodik', 'Nama Sekolah', 'Alamat Sekolah', 'Telepon Sekolah', 'Nama Pimpinan')
    $teacherHeaders = @('NPSN Dapodik', 'ID PTK Dapodik', 'Nama Guru')
    $classBytes = Convert-RowsToUtf8Csv -Rows $classesForCsv -Headers $classHeaders
    $studentBytes = Convert-RowsToUtf8Csv -Rows $studentsForCsv -Headers $studentHeaders
    $schoolBytes = Convert-RowsToUtf8Csv -Rows $schoolForCsv -Headers $schoolHeaders
    $teacherBytes = Convert-RowsToUtf8Csv -Rows $teachersForCsv -Headers $teacherHeaders

    Add-Type -AssemblyName System.Net.Http
    $httpClient = New-Object System.Net.Http.HttpClient
    $httpClient.Timeout = [TimeSpan]::FromSeconds(90)
    $httpClient.DefaultRequestHeaders.Authorization = [System.Net.Http.Headers.AuthenticationHeaderValue]::new('Bearer', $launch.Secret)
    $form = New-Object System.Net.Http.MultipartFormDataContent

    $classContent = [System.Net.Http.ByteArrayContent]::new($classBytes)
    $classContent.Headers.ContentType = [System.Net.Http.Headers.MediaTypeHeaderValue]::Parse('text/csv; charset=utf-8')
    $form.Add($classContent, 'class_csv', 'class-groups.csv')
    $studentContent = [System.Net.Http.ByteArrayContent]::new($studentBytes)
    $studentContent.Headers.ContentType = [System.Net.Http.Headers.MediaTypeHeaderValue]::Parse('text/csv; charset=utf-8')
    $form.Add($studentContent, 'student_csv', 'students.csv')
    $schoolContent = [System.Net.Http.ByteArrayContent]::new($schoolBytes)
    $schoolContent.Headers.ContentType = [System.Net.Http.Headers.MediaTypeHeaderValue]::Parse('text/csv; charset=utf-8')
    $form.Add($schoolContent, 'school_csv', 'school-profile.csv')
    $teacherContent = [System.Net.Http.ByteArrayContent]::new($teacherBytes)
    $teacherContent.Headers.ContentType = [System.Net.Http.Headers.MediaTypeHeaderValue]::Parse('text/csv; charset=utf-8')
    $form.Add($teacherContent, 'teacher_csv', 'teachers.csv')

    $uploadUrl = $launch.AppUrl + '/dapodik-helper/import-sessions/' + $launch.SessionId + '/upload'
    $response = $httpClient.PostAsync($uploadUrl, $form).GetAwaiter().GetResult()
    if (-not $response.IsSuccessStatusCode) {
        throw "RaporPAUD menolak transfer helper (HTTP $([int] $response.StatusCode)). Mulai sesi impor baru dari aplikasi."
    }
    $responseJson = $response.Content.ReadAsStringAsync().GetAwaiter().GetResult() | ConvertFrom-Json
    if ([string]::IsNullOrWhiteSpace($responseJson.preview_url)) { throw 'Server tidak mengembalikan tautan pratinjau.' }
    $previewUri = $null
    if (-not [Uri]::TryCreate([string] $responseJson.preview_url, [UriKind]::Absolute, [ref] $previewUri) -or
        $previewUri.GetLeftPart([UriPartial]::Authority) -cne $trustedAppOrigin.TrimEnd('/')) {
        throw 'Tautan pratinjau tidak berasal dari origin RaporPAUD yang dipin dalam helper.'
    }

    Write-Host 'Data terpilih berhasil dikirim melalui HTTPS. Tiket helper hanya berlaku sekali.' -ForegroundColor Green
    Start-Process -FilePath $previewUri.AbsoluteUri
}
catch {
    Write-Error $_.Exception.Message
    exit 1
}
finally {
    if ($form) { $form.Dispose() }
    if ($httpClient) { $httpClient.Dispose() }
    $dapodikToken = $null
    $secureToken = $null
    [GC]::Collect()
}
