<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Capaian Pembelajaran - {{ $student->full_name }}</title>
    <style>
        /* ============================================================
           HALAMAN — sesuai panduan RAPOR PM PAUD (A4)
           margin: atas 1.8cm | kanan 1.8cm | bawah 1.8cm | kiri 2.5cm
           ============================================================ */
        @page { size: A4; margin: 1.8cm 1.8cm 1.8cm 2.5cm; }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11pt;
            color: #000000;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .pb-after  { page-break-after: always; }
        .pb-before { page-break-before: always; }
        .no-break  { page-break-inside: avoid; }

        /* Garis bantu isian (titik-titik seperti pada panduan) */
        .ph {
            display: inline-block;
            border-bottom: 1px dotted #000000;
            padding-bottom: 1.5pt;
            vertical-align: baseline;
            min-width: 30pt;
        }
        .ph-solid { border-bottom: 1px solid #000000; }

        /* Huruf ceklis memakai DejaVu (bawaan dompdf) agar glyph √ / ✓ tampil */
        .ck {
            font-family: "DejaVu Sans", sans-serif;
            font-weight: bold;
        }

        /* Judul umum */
        .h-center { text-align: center; font-weight: bold; }
        .h-14 { font-size: 13pt; line-height: 1.4; }   /* 14pt Calibri */
        .h-16 { font-size: 15pt; line-height: 1.4; }   /* 16pt Calibri */
        .h-12 { font-size: 11pt; line-height: 1.4; }   /* 12pt Calibri */

        /* ============================ 1. SAMPUL ============================ */
        .cover-logo { text-align: center; }
        .cover-logo img { width: 135pt; }
        .cover-title {
            text-align: center;
            font-weight: bold;
            font-size: 17pt;
            line-height: 1.4;
            margin-top: 10pt;
        }
        .cover-info {
            width: 385pt;
            margin-left: 18pt;
            border-collapse: collapse;
            font-size: 15pt;
            line-height: 1.25;
            margin-top: 29pt;
        }
        .cover-info td { padding: 5.3pt 0; vertical-align: top; }
        .cover-info td.c-label { width: 121.6pt; }
        .cover-info td.c-colon { width: 12pt; }
        .cover-nama-label {
            text-align: center;
            font-weight: bold;
            font-size: 15pt;
            margin-top: 26pt;
        }
        .cover-nama-line { text-align: center; margin-top: 33pt; font-size: 15pt; }
        .cover-nis {
            width: 315pt;
            margin-left: 85pt;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 13.5pt;
            line-height: 1.25;
            margin-top: 1pt;
        }
        .cover-nis td { padding: 2pt 0; vertical-align: top; }
        .cover-nis td.c-label { width: 175pt; }
        .cover-nis td:nth-child(2) { width: 21.5pt; }
        .cover-nis td.c-val { font-size: 13pt; }
        .cover-footer {
            text-align: center;
            font-weight: bold;
            font-size: 17pt;
            line-height: 1.4;
            margin-top: 89pt;
        }

        /* ======================= 2. PETUNJUK & BIODATA ======================= */
        .guide-list {
            width: 100%;
            border-collapse: collapse;
            margin-top: 43pt;
            font-size: 11pt;
            line-height: 21.9pt;
        }
        .guide-list td { vertical-align: top; padding: 0; }
        .guide-list td.g-num { width: 18pt; }
        .guide-list td.g-txt { text-align: justify; }

        .bio-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
            margin-top: 25pt;
        }
        .bio-table td { padding: 4.7pt 0; vertical-align: top; line-height: 1.25; }
        .bio-table td.c-num   { width: 32.6pt; text-align: right; padding-right: 0; }
        .bio-table td.c-label { width: 207.5pt; font-size: 13pt; padding-left: 8.2pt; }
        .bio-table td.c-colon { width: 19.3pt; }

        .bio-sign { width: 100%; border-collapse: collapse; margin-top: 27pt; }
        .bio-sign td { vertical-align: top; }
        .bio-sign td.c-photo { width: 252pt; }
        .photo-box {
            width: 77pt;
            margin-left: 140pt;
            margin-top: 7pt;
            border-collapse: collapse;
        }
        .photo-box td.pb-cell {
            border: 0.5pt solid #000000;
            height: 105pt;
            text-align: center;
            vertical-align: middle;
            font-size: 10pt;
            font-style: italic;
            line-height: 1.7;
        }
        .photo-box img { max-width: 71pt; max-height: 99pt; }
        .sig-date3 { font-size: 11pt; line-height: 1.4; }
        .sig-kepala3 { font-size: 11pt; line-height: 1.4; margin-top: 10pt; }
        .sig-line3 { margin-top: 64pt; font-size: 11pt; }

        /* ==================== 3. CAPAIAN PEMBELAJARAN (ATP) ==================== */
        .elem-title { font-size: 11pt; font-weight: bold; line-height: 1.3; margin-top: 38pt; }
        .elem-letter { display: inline-block; width: 18pt; }
        .elem-desc {
            font-size: 11pt;
            margin-left: 18pt;
            margin-top: 3pt;
            line-height: 1.3;
            text-align: justify;
        }

        .atp {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 11pt;
            margin-top: 5pt;
        }
        /* Panduan TIDAK mengulang baris judul (thead) di setiap halaman lanjutan */
        .atp thead { display: table-row-group; }
        .atp th, .atp td {
            border-left: 0.5pt solid #000000;
            border-right: 0.5pt solid #000000;
        }
        .atp th:nth-child(1) { width: 21.65%; }
        .atp th:nth-child(2) { width: 21.65%; }
        .atp th:nth-child(3) { width: 39.3%; }
        .atp th:nth-child(4) { width: 3.95%; }
        .atp th:nth-child(5) { width: 3.95%; }
        .atp th {
            border-top: 0.5pt solid #000000;
            border-bottom: 0.5pt solid #000000;
            font-size: 11pt;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            line-height: 1.25;
            padding: 2pt 4pt;
        }
        .atp td {
            padding: 1.5pt 6pt;
            vertical-align: top;
            text-align: justify;
            line-height: 1.25;
        }
        .atp td.c-sub  { padding-left: 6pt; padding-right: 6pt; }
        .atp td.c-goal { padding-left: 10pt; padding-right: 6pt; }
        .atp td.c-alur { padding-left: 10pt; padding-right: 6pt; }
        .atp td.c-ck   { text-align: center; vertical-align: middle; padding: 1.5pt 2pt; }
        /* Garis horizontal hanya muncul sesuai penggabungan sel pada panduan:
           - baris baru subelemen  -> garis penuh
           - baris baru tujuan      -> garis mulai kolom Tujuan
           - baris frasa baru       -> garis hanya kolom Alur/BM/SM            */
        .atp td.t  { border-top: 0.5pt solid #000000; }
        .atp tr:last-child td { border-bottom: 0.5pt solid #000000; }
        .atp tr { page-break-inside: avoid; }

        /* ==================== 4. LAPORAN CAPAIAN PEMBELAJARAN ==================== */
        .meta {
            width: 437.6pt;
            margin-left: 5.4pt;
            border-collapse: collapse;
            font-size: 11pt;
            margin-top: 6pt;
        }
        .meta td { padding: 3pt 0; line-height: 1.45; vertical-align: top; }
        .meta td.m-l1 { width: 120.5pt; }
        .meta td.m-l2 { width: 148.8pt; }
        .meta td.m-l3 { width: 85pt; }

        .narr-wrap { margin-top: 26pt; }
        .narr-wrap.tight { margin-top: 24pt; }
        .narr { width: 478.1pt; margin-left: -5.1pt; border-collapse: collapse; }
        .narr td { border: 0.5pt solid #000000; }
        .narr-head {
            font-size: 13pt;
            font-weight: bold;
            text-align: center;
            padding: 5.6pt 6pt;
            line-height: 1.3;
        }
        .narr-body { padding: 0 4.6pt; }
        .narr-text {
            font-size: 11pt;
            line-height: 1.8;
            text-align: justify;
            padding-top: 6pt;
            padding-bottom: 6pt;
        }
        .rule { line-height: 1; }

        .photo-strip { width: 100%; border-collapse: collapse; margin-top: 8pt; margin-bottom: 4pt; }
        .photo-strip td { width: 33.33%; text-align: center; vertical-align: middle; padding: 3pt; }
        .photo-strip img { max-width: 100%; max-height: 84pt; border: 1px solid #d1d5db; padding: 2pt; background: #ffffff; }

        /* ==================== 5. REFLEKSI, KETIDAKHADIRAN, TANDA TANGAN ==================== */
        .abs-wrap { width: 100%; border-collapse: collapse; margin-top: 20pt; table-layout: fixed; }
        .abs-wrap td:nth-child(1) { width: 25.5%; }
        .abs-wrap td:nth-child(2) { width: 13.5%; }
        .abs-wrap td:nth-child(3) { width: 22.4%; }
        .abs-wrap td:nth-child(4) { width: 14.9%; }
        .abs-wrap td:nth-child(5) { width: 23.7%; }
        .abs-wrap td { vertical-align: top; padding: 0; }
        .abs-box { width: 100%; border-collapse: collapse; font-size: 11pt; }
        .abs-box td { border: 0.5pt solid #000000; text-align: center; }
        .abs-box td.v { height: 17.7pt; padding: 2pt 3pt; line-height: 1.3; }
        .abs-box td.l { height: 14.6pt; padding: 0 3pt; line-height: 1.45; }

        .sig-date14 {
            text-align: right;
            padding-right: 92pt;
            margin-top: 17pt;
            font-size: 11pt;
            line-height: 1.4;
        }
        .sig14 { width: 100%; border-collapse: collapse; font-size: 11pt; margin-top: 16pt; }
        .sig14 td { width: 50%; text-align: center; vertical-align: top; padding: 0; }
        .sig-label { line-height: 1.4; }
        .sig-space { height: 70pt; }
        .mengetahui {
            text-align: center;
            font-size: 11pt;
            line-height: 1.35;
            margin-top: 12pt;
        }
        .sig-bottom { text-align: center; margin-top: 62pt; font-size: 11pt; }

        /* ============================ 6. LEMBAR MUTASI ============================ */
        .mut-sub { font-weight: bold; font-size: 11pt; line-height: 1.4; margin-top: 39pt; }
        .mut-sub .n { display: inline-block; width: 14.2pt; }
        .mut-rows { width: 100%; border-collapse: collapse; font-size: 11pt; margin-top: 13pt; }
        .mut-rows td { padding: 6pt 0; line-height: 1.3; vertical-align: top; }
        .mut-rows td.c-label { width: 180pt; }
        .mut-rows.m2 td.c-label { width: 108pt; }

        .mut-date-r { text-align: left; margin-top: 59pt; font-size: 11pt; line-height: 1.4; }
        .mut-sign { width: 100%; border-collapse: collapse; font-size: 11pt; margin-top: 13pt; }
        .mut-sign td { width: 50%; vertical-align: top; padding: 0; }
        .mut-sign td.blk-r { text-align: right; }
        .mut-sign .blk { display: inline-block; }
        .mut-sign .lbl { text-align: center; line-height: 1.4; }
        .mut-sign .ln { margin-top: 62pt; }

        .mut-date-c { text-align: center; margin-top: 34pt; font-size: 11pt; line-height: 1.4; }
        .mut-kepala-c { text-align: center; margin-top: 12pt; font-size: 11pt; line-height: 1.4; }
        .mut-line-c { text-align: center; margin-top: 64pt; font-size: 11pt; }

        /* Cap status internal (bukan TTE); Dompdf mengulang elemen fixed di tiap halaman. */
        .review-status-header {
            position: fixed;
            top: 6pt;
            right: 0;
            width: 285pt;
            text-align: right;
            font-size: 7pt;
            font-weight: bold;
            color: #333333;
        }
        .review-watermark {
            position: fixed;
            top: 390pt;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 30pt;
            font-weight: bold;
            color: #d0d0d0;
        }
    </style>
</head>
<body>

@php
    /* ---------------------------------------------------------------
       Helper isian: nilai tampil apa adanya; bila kosong diganti
       garis titik-titik selebar seperti pada panduan.
       --------------------------------------------------------------- */
    $fill = function ($value, $width, $font = 11, $ch = '…') {
        if ($value !== null && $value !== '') {
            return '<span>' . e($value) . '</span>';
        }
        $unit = $font * ($ch === '.' ? 0.278 : 1.0);
        $n = max(4, (int) round($width / $unit));
        return '<span>' . str_repeat($ch, $n) . '</span>';
    };

    /* Garis tanda tangan: selalu bergaris, di atasnya nama bila tersedia.
       memakai min-width agar nama panjang ikut memperlebar garisnya. */
    $sig = function ($name, $width, $solid = false, $font = 11) {
        $cls = 'ph' . ($solid ? ' ph-solid' : '');
        if ($name !== null && $name !== '') {
            $v = e($name);
        } else {
            $v = str_repeat('…', max(4, (int) round($width / $font)));
        }
        return '<span class="' . $cls . '" style="min-width:' . (float) $width . 'pt">' . $v . '</span>';
    };

    /* Baris-baris titik (karakter …) di dalam kotak narasi — persis panduan.
       $font = ukuran huruf titik (12pt umum, 14pt untuk Refleksi Orang Tua). */
    $rules = function (int $count, int $pitch, int $font = 12) {
        $dots = str_repeat('…', $font >= 14 ? 33 : 38);
        $html = '';
        for ($i = 0; $i < $count; $i++) {
            $html .= '<div class="rule" style="height:' . $pitch . 'pt;font-size:' . $font . 'pt">' . $dots . '</div>';
        }
        return $html;
    };

    $cityLabel = !empty($tenant->regency)
        ? trim(preg_replace('/^(Kabupaten|Kota)\s+/i', '', $tenant->regency))
        : 'Indramayu';

    $reportDateText = !empty($period->report_date)
        ? $period->report_date->locale('id')->translatedFormat('d F Y')
        : now()->locale('id')->translatedFormat('d F Y');

    $checklistData = $report->atp_checklist ?? [];
    $objectivesCollection = $objectivesByAspect ?? collect();
    $homeroomTeacherName = $student->classGroup?->homeroomTeacher?->name ?? null;
    $classGroupName = $student->classGroup?->name ?? '-';
    $headmasterName = $tenant->headmaster_name ?? null;

    $reviewStatusLabels = [
        'draft' => 'DRAF — BELUM DITINJAU',
        'submitted' => 'MENUNGGU TINJAUAN — BELUM FINAL',
        'changes_requested' => 'PERLU REVISI — BUKAN RAPOR FINAL',
        'published' => 'FINAL — DISETUJUI',
    ];
    $reviewStatusText = $reviewStatusLabels[$report->status] ?? 'STATUS BELUM DIKENALI — JANGAN DIBAGIKAN';
    $reviewApprovalText = null;
    if ($report->status === 'published') {
        if ($report->reviewedBy && $report->reviewed_at) {
            $reviewApprovalText = 'Persetujuan internal: ' . $report->reviewedBy->name
                . ' · ' . $report->reviewed_at->locale('id')->translatedFormat('d F Y H:i');
        } else {
            $reviewStatusText = 'FINAL — PERSETUJUAN INTERNAL TIDAK TERCATAT';
            $reviewApprovalText = 'Data rapor ini tidak menyimpan nama/waktu persetujuan';
        }
    }

    $genderLabel = match ($student->gender ?? null) {
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
        default => '-',
    };

    $birthDateText = !empty($student->birth_date)
        ? $student->birth_date->locale('id')->translatedFormat('d F Y')
        : '-';

    $nisnNis = ($student->nisn ?: $student->nis)
        ? trim(($student->nisn ?: '-') . ' / ' . ($student->nis ?: '-'))
        : '';

    $hasPhysical = $tenant->isReportSectionEnabled('enable_physical_attendance', true);
    $hasCover    = $tenant->isReportSectionEnabled('enable_cover', true);
    $hasBiodata  = $tenant->isReportSectionEnabled('enable_biodata', true);
    $hasAtp      = $tenant->isReportSectionEnabled('enable_atp_checklist', true) && $objectivesCollection->isNotEmpty();

    /* Elemen ATP persis seperti panduan: A, B, C beserta kalimat pengantarnya */
    $atpElements = [
        'religion_moral' => [
            'letter' => 'A.',
            'title'  => 'ELEMEN: NILAI AGAMA DAN BUDI PEKERTI',
            'desc'   => 'Penahapan penguasaan kompetensi dan konsep pengetahuan yang ada di dalam subelemen menjadi alur tujuan pembelajaran pada elemen Nilai Agama dan Budi Pekerti',
        ],
        'identity' => [
            'letter' => 'B.',
            'title'  => 'ELEMEN: JATI DIRI',
            'desc'   => 'Tahapan penguasaan kompetensi dan konsep pengetahuan yang ada di dalam subelemen menjadi alur tujuan pembelajaran pada elemen Jati Diri',
        ],
        'literacy_steam' => [
            'letter' => 'C.',
            'title'  => 'DASAR-DASAR LITERASI, MATEMATIKA, SAINS, TEKNOLOGI, REKAYASA, DAN SENI',
            'desc'   => 'Penahapan penguasaan kompetensi dan konsep pengetahuan yang ada di dalam sub elemen menjadi alur tujuan pembelajaran pada elemen Dasar-dasar Literasi, Matematika, Sains, Teknologi, Rekayasa, dan seni.',
        ],
    ];

    /* Susunan baris tabel ATP: subelemen & tujuan bernomor,
       frasa "Murid ..." satu baris, ceklis BM/SM di dua kolom terakhir. */
    $buildAtpRows = function ($objs, string $aspectKey) use ($checklistData) {
        $clean = [];
        foreach ($objs as $o) {
            $sub  = trim(preg_replace('/^\s*\d+\s*[.)]?\s*/u', '', (string) $o->sub_element));
            $goal = trim(preg_replace('/^\s*\d+\s*[.)]?\s*/u', '', (string) $o->learning_goal));
            $clean[] = ['o' => $o, 'sub' => $sub, 'goal' => $goal];
        }

        $rows = [];
        $n = count($clean);
        $subNum = 0;
        $goalNum = 0;

        for ($i = 0; $i < $n; $i++) {
            $cur = $clean[$i];
            $newSub  = ($i === 0) || ($cur['sub'] !== $clean[$i - 1]['sub']);
            $newGoal = $newSub || ($cur['goal'] !== $clean[$i - 1]['goal']);

            if ($newSub) {
                $subNum++;
                $goalNum = 0;
            }
            if ($newGoal) {
                $goalNum++;
            }

            $rows[] = [
                'newSub'  => $newSub,
                'newGoal' => $newGoal,
                'subNum'  => $subNum,
                'goalNum' => $goalNum,
                'sub'     => $cur['sub'],
                'goal'    => $cur['goal'],
                'phrase'  => (string) $cur['o']->phrase,
                'status'  => $checklistData[$aspectKey][$cur['o']->id] ?? null,
            ];
        }

        return $rows;
    };

    /* Kotak narasi — judul berwarna sesuai panduan:
       Nilai Agama = hijau, Jati Diri = biru, Literasi = kuning muda,
       7 Kebiasaan = biru toska, P5 = oranye (bila diaktifkan). */
    $mainSections = [
        [
            'enabled' => $tenant->isReportSectionEnabled('enable_religion_moral', true),
            'title'   => 'Nilai Agama dan Budi Pekerti',
            'color'   => '#92d050',
            'text'    => $report->religion_moral_narrative ?? null,
            'photos'  => $religionPhotos ?? [],
            'minH'    => 241.8,
        ],
        [
            'enabled' => $tenant->isReportSectionEnabled('enable_identity', true),
            'title'   => 'Jati Diri',
            'color'   => '#8eaadb',
            'text'    => $report->identity_narrative ?? null,
            'photos'  => $identityPhotos ?? [],
            'minH'    => 241.8,
        ],
        [
            'enabled' => $tenant->isReportSectionEnabled('enable_literacy_steam', true),
            'title'   => 'Dasar - Dasar Literasi, Matematika, Sains Teknologi Rekayasa dan Seni',
            'color'   => '#ffe599',
            'text'    => $report->literacy_steam_narrative ?? null,
            'photos'  => $literacyPhotos ?? [],
            'minH'    => 241.8,
        ],
        [
            'enabled' => $tenant->isReportSectionEnabled('enable_7_habits', true),
            'title'   => '7 Kebiasaan Anak Indonesia Hebat',
            'color'   => '#72e7f3',
            'text'    => $report->habits_narrative ?? null,
            'photos'  => $habitsPhotos ?? [],
            'minH'    => 241.8,
        ],
        [
            'enabled' => $tenant->isReportSectionEnabled('enable_p5', false),
            'title'   => 'Projek Penguatan Profil Pelajar Pancasila (P5)',
            'color'   => '#f4b183',
            'text'    => $report->p5_narrative ?? null,
            'photos'  => $p5Photos ?? [],
            'minH'    => 241.8,
        ],
    ];

    $renderNarrative = function (array $sec) use ($rules) {
        $txt = trim((string) ($sec['text'] ?? ''));
        $photos = array_filter($sec['photos'] ?? []);
        [$rc, $rp, $rf] = $sec['rules'] ?? [11, 22, 12]; // jumlah baris, jarak (pt), ukuran titik (pt)

        $inner = '';
        if ($txt !== '') {
            $inner .= '<div class="narr-text">' . nl2br(e($txt)) . '</div>';
        } elseif (empty($photos)) {
            $inner .= $rules($rc, $rp, $rf); // baris titik seperti panduan
        }

        if (! empty($photos)) {
            $inner .= '<table class="photo-strip">';
            foreach (collect($photos)->chunk(3) as $row) {
                $inner .= '<tr>';
                foreach ($row as $src) {
                    $inner .= '<td><img src="' . e($src) . '" alt="Dokumentasi Kegiatan"></td>';
                }
                for ($i = $row->count(); $i < 3; $i++) {
                    $inner .= '<td></td>';
                }
                $inner .= '</tr>';
            }
            $inner .= '</table>';
        }

        return '<table class="narr no-break">'
            . '<tr><td class="narr-head" style="background-color:' . $sec['color'] . '">' . e($sec['title']) . '</td></tr>'
            . '<tr><td class="narr-body"><div class="narr-inner" style="min-height:' . (float) $sec['minH'] . 'pt">' . $inner . '</div></td></tr>'
            . '</table>';
    };
@endphp

<div class="review-status-header">{{ $reviewStatusText }}@if($reviewApprovalText) · {{ $reviewApprovalText }}@endif</div>
@if($report->status !== 'published')
    <div class="review-watermark">{{ $reviewStatusText }}</div>
@endif

{{-- ==================== 1. HALAMAN SAMPUL ==================== --}}
@if($hasCover)
    <div class="pb-after">
        <div class="cover-logo">
            @if(!empty($logoBase64))
                <img src="{{ $logoBase64 }}" alt="Logo Lembaga">
            @else
                <div style="height:137pt;"></div>
            @endif
        </div>

        <div class="cover-title">
            LAPORAN CAPAIAN PEMBELAJARAN ANAK<br>
            PENDIDIKAN ANAK USIA DINI
        </div>

        <table class="cover-info">
            <tr><td class="c-label">Nama Lembaga</td><td class="c-colon">:</td><td><strong>{{ $tenant->name }}</strong></td></tr>
            <tr><td class="c-label">NPSN</td><td class="c-colon">:</td><td>{!! $fill($tenant->npsn, 213, 15, '.') !!}</td></tr>
            <tr><td class="c-label">Alamat Sekolah</td><td class="c-colon">:</td><td>{!! $fill($tenant->address, 213, 15, '.') !!}</td></tr>
            <tr><td class="c-label">Desa / Kelurahan</td><td class="c-colon">:</td><td>{!! $fill($tenant->village, 213, 15, '.') !!}</td></tr>
            <tr><td class="c-label">Kecamatan</td><td class="c-colon">:</td><td>{!! $fill($tenant->district, 213, 15, '.') !!}</td></tr>
            <tr><td class="c-label">Kabupaten / Kota</td><td class="c-colon">:</td><td>{!! $fill($tenant->regency ?: 'Kabupaten Indramayu', 213, 15, '.') !!}</td></tr>
            <tr><td class="c-label">Provinsi</td><td class="c-colon">:</td><td>{!! $fill($tenant->province ?: 'Jawa Barat', 213, 15, '.') !!}</td></tr>
        </table>

        <div class="cover-nama-label">NAMA MURID</div>
        <div class="cover-nama-line">{!! $sig($student->full_name, 218, false, 15) !!}</div>

        <table class="cover-nis">
            <tr><td class="c-label">Nomor Induk</td><td>:</td><td class="c-val">{!! $fill($student->nis, 117, 13.5, '.') !!}</td></tr>
            <tr><td class="c-label">Nomor Induk Siswa Nasional</td><td>:</td><td class="c-val">{!! $fill($student->nisn, 117, 13.5, '.') !!}</td></tr>
        </table>

        <div class="cover-footer">
            DINAS PENDIDIKAN DAN KEBUDAYAAN<br>
            {{ strtoupper($tenant->regency ?: 'KABUPATEN INDRAMAYU') }}
        </div>
    </div>
@endif

{{-- ==================== 2. PETUNJUK PENGGUNAAN ==================== --}}
<div class="pb-after">
    <div class="h-center h-14">PETUNJUK PENGGUNAAN</div>
    <table class="guide-list">
        <tr><td class="g-num">1.</td><td class="g-txt">Buku Laporan Capaian Pembelajaran Anak Kurikulum Merdeka PAUD dipergunakan selama Murid mengikuti seluruh program pembelajaran di sekolah.</td></tr>
        <tr><td class="g-num">2.</td><td class="g-txt">Apabila Murid pindah sekolah, buku Laporan Capaian Pembelajaran Anak dibawa oleh Murid yang bersangkutan untuk dipergunakan di sekolah baru sebagai bukti pencapaian kompetensi dengan meninggalkan arsip di sekolah asal.</td></tr>
        <tr><td class="g-num">3.</td><td class="g-txt">Apabila buku Laporan Capaian Pembelajaran Anak hilang, dapat diganti dengan yang baru dan diisi dengan nilai-nilai yang dikutip dari buku induk sekolah asal murid dan disahkan oleh kepala sekolah bersangkutan.</td></tr>
        <tr><td class="g-num">4.</td><td class="g-txt">Identitas satuan PAUD dan identitas Murid diisi sesuai dengan data lembaga dan data Murid bersangkutan.</td></tr>
        <tr><td class="g-num">5.</td><td class="g-txt">Penilaian Capaian Pembelajaran Murid dilakukan secara otentik selama murid mengikuti pendidikan di Satuan Pendidikan Anak Usia dini berdasarkan catatan anekdot, catatan hasil karya, ceklis capaian perkembangan, dan foto berseri.</td></tr>
        <tr><td class="g-num">6.</td><td class="g-txt">Buku Laporan Capaian Pembelajaran Anak harus dilengkapi pas foto ukuran 3 &times; 4 cm, dan pengisiannya dilakukan oleh guru kelas, diisi dengan cara memberikan ceklis (<span class="ck">&radic;</span>) perkembangan yang belum muncul (BM) dan sudah muncul (SM) serta narasi /uraian deskripsi pada setiap Capaian Pembelajaran yang berisi catatan penting berkaitan dengan Murid.</td></tr>
    </table>
</div>

{{-- ==================== 3. KETERANGAN DIRI MURID ==================== --}}
<div class="pb-after">
    <div class="h-center h-14">KETERANGAN DIRI MURID</div>
    <table class="bio-table">
        <tr><td class="c-num">1.</td><td class="c-label">Nama Murid</td><td class="c-colon">:</td><td><strong>{{ $student->full_name }}</strong></td></tr>
        <tr><td class="c-num">2.</td><td class="c-label">Nama Panggilan</td><td class="c-colon">:</td><td>{!! $fill($student->nickname, 135) !!}</td></tr>
        <tr><td class="c-num">3.</td><td class="c-label">Nomor Induk</td><td class="c-colon">:</td><td>{!! $fill($student->nis, 135) !!}</td></tr>
        <tr><td class="c-num">4.</td><td class="c-label">NISN / NIS</td><td class="c-colon">:</td><td>{!! $fill($nisnNis, 135) !!}</td></tr>
        <tr><td class="c-num">5.</td><td class="c-label">Jenis Kelamin</td><td class="c-colon">:</td><td>{!! $fill($genderLabel === '-' ? '' : $genderLabel, 135) !!}</td></tr>
        <tr><td class="c-num">6.</td><td class="c-label">Tempat, Tanggal Lahir</td><td class="c-colon">:</td><td>{!! $fill(trim(($student->birth_place ?: '-') . ', ' . $birthDateText, ' ,'), 135) !!}</td></tr>
        <tr><td class="c-num">7.</td><td class="c-label">Agama</td><td class="c-colon">:</td><td>{!! $fill($student->religion, 135) !!}</td></tr>
        <tr><td class="c-num">8.</td><td class="c-label">Anak Ke</td><td class="c-colon">:</td><td>{!! $fill($student->child_order, 135) !!}</td></tr>
        <tr><td class="c-num">9.</td><td class="c-label">Orang Tua / Wali*)</td><td class="c-colon">:</td><td>{!! $fill(null, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Nama Ayah</td><td class="c-colon">:</td><td>{!! $fill($student->father_name ?: $student->parent_name, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Nama Ibu</td><td class="c-colon">:</td><td>{!! $fill($student->mother_name, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Nomor HP / Telepon</td><td class="c-colon">:</td><td>{!! $fill($student->parent_phone, 135) !!}</td></tr>
        <tr><td class="c-num">10.</td><td class="c-label">Pekerjaan Orang Tua / Wali*)</td><td class="c-colon">:</td><td>{!! $fill(null, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Ayah</td><td class="c-colon">:</td><td>{!! $fill($student->father_job, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Ibu</td><td class="c-colon">:</td><td>{!! $fill($student->mother_job, 135) !!}</td></tr>
        <tr><td class="c-num">11.</td><td class="c-label">Alamat Orang Tua / Wali*)</td><td class="c-colon">:</td><td>{!! $fill(null, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Jalan</td><td class="c-colon">:</td><td>{!! $fill($student->address_street, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Desa / Kelurahan</td><td class="c-colon">:</td><td>{!! $fill($student->address_village, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Kecamatan</td><td class="c-colon">:</td><td>{!! $fill($student->address_district, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Kabupaten / Kota</td><td class="c-colon">:</td><td>{!! $fill($student->address_regency, 135) !!}</td></tr>
        <tr><td class="c-num"></td><td class="c-label">Provinsi</td><td class="c-colon">:</td><td>{!! $fill($student->address_province, 135) !!}</td></tr>
    </table>

    <table class="bio-sign">
        <tr>
            <td class="c-photo">
                <table class="photo-box">
                    <tr><td class="pb-cell">
                        @if(!empty($studentPhotoBase64))
                            <img src="{{ $studentPhotoBase64 }}" alt="Pas Foto 3x4">
                        @else
                            Foto<br>3 &times; 4
                        @endif
                    </td></tr>
                </table>
            </td>
            <td>
                <div class="sig-date3">{{ $cityLabel }}, {!! $fill($reportDateText, 90) !!}</div>
                <div class="sig-kepala3">Kepala {{ $tenant->name }}</div>
                <div class="sig-line3">{!! $sig($headmasterName, 168, true) !!}</div>
            </td>
        </tr>
    </table>
</div>

{{-- ==================== 4. CAPAIAN PEMBELAJARAN (ATP) ==================== --}}
@if($hasAtp)
    <div class="pb-after">
        <div class="h-center h-14">CAPAIAN PEMBELAJARAN<br>Usia 3 &ndash; 6 Tahun</div>

        @php $firstElement = true; @endphp
        @foreach($atpElements as $aspectKey => $element)
            @if(isset($objectivesCollection[$aspectKey]) && $objectivesCollection[$aspectKey]->isNotEmpty())
                @php
                    $rows = $buildAtpRows($objectivesCollection[$aspectKey], $aspectKey);
                @endphp
                <div class="elem-title" {!! $firstElement ? '' : 'style="margin-top:18pt"' !!}>
                    <span class="elem-letter">{{ $element['letter'] }}</span>{{ $element['title'] }}
                </div>
                <div class="elem-desc">{{ $element['desc'] }}</div>
                @php $firstElement = false; @endphp

                <table class="atp">
                    <thead>
                        <tr>
                            <th width="22.1%" style="background-color:#92d050">Subelemen</th>
                            <th width="23.5%" style="background-color:#ffe599">Tujuan<br>Pembelajaran</th>
                            <th width="42.5%" style="background-color:#ffc000">Alur Tujuan Pembelajaran<br>Usia 3 &ndash; 6 Tahun</th>
                            <th width="5.95%" style="background-color:#b4c6e7">BM</th>
                            <th width="5.95%" style="background-color:#fba9e4">SM</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $r)
                            <tr>
                                <td class="c-sub {{ $r['newSub'] ? 't' : '' }}">
                                    @if($r['newSub']){{ $r['subNum'] }}. {{ $r['sub'] }}@endif
                                </td>
                                <td class="c-goal {{ $r['newGoal'] ? 't' : '' }}">
                                    @if($r['newGoal']){{ $r['goalNum'] }}. {{ $r['goal'] }}@endif
                                </td>
                                <td class="c-alur t">{{ $r['phrase'] }}</td>
                                <td class="c-ck t">@if($r['status'] === 'BM')<span class="ck">&#10003;</span>@endif</td>
                                <td class="c-ck t">@if($r['status'] === 'SM')<span class="ck">&#10003;</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @endforeach
    </div>
@endif

{{-- ============ 5. LAPORAN CAPAIAN PEMBELAJARAN — BAGIAN 1 ============ --}}
<div class="pb-after">
    <div class="h-center h-16">LAPORAN CAPAIAN PEMBELAJARAN</div>

    <table class="meta">
        <tr>
            <td class="m-l1">Nama Lembaga</td>
            <td class="m-l2">: <strong>{{ $tenant->name }}</strong></td>
            <td class="m-l3">Kelas /Rombel</td>
            <td>: {!! $fill($classGroupName ?: '-', 111) !!}</td>
        </tr>
        <tr>
            <td class="m-l1">Nama Murid</td>
            <td class="m-l2">: <strong>{{ $student->full_name }}</strong></td>
            <td class="m-l3">Fase</td>
            <td>: {!! $fill('Fondasi', 83) !!}</td>
        </tr>
        <tr>
            <td class="m-l1">Semester / TA</td>
            <td class="m-l2">: {!! $fill($period ? trim(($period->name ?? '-') . ' / ' . ($period->academic_year ?? '-')) : '', 111) !!}</td>
            <td class="m-l3">Tinggi Badan</td>
            <td>: {!! $fill($hasPhysical && !empty($report->height_cm) ? $report->height_cm . ' cm' : '', 83) !!}</td>
        </tr>
        <tr>
            <td class="m-l1">Guru Kelas</td>
            <td class="m-l2">: {!! $fill($homeroomTeacherName, 111) !!}</td>
            <td class="m-l3">Berat Badan</td>
            <td>: {!! $fill($hasPhysical && !empty($report->weight_kg) ? $report->weight_kg . ' kg' : '', 83) !!}</td>
        </tr>
    </table>

    @php $firstBox = true; @endphp
    @foreach($mainSections as $idx => $sec)
        @if($idx <= 1 && $sec['enabled'])
            <div class="narr-wrap" style="margin-top:{{ $firstBox ? 0 : 24 }}pt">
                {!! $renderNarrative($sec) !!}
            </div>
            @php $firstBox = false; @endphp
        @endif
    @endforeach
</div>

{{-- ============ 6. LAPORAN CAPAIAN PEMBELAJARAN — BAGIAN 2 ============ --}}
<div class="pb-after">
    @php $firstBox = true; @endphp
    @foreach($mainSections as $idx => $sec)
        @if($idx >= 2 && $sec['enabled'])
            <div class="narr-wrap" style="margin-top:{{ $firstBox ? 0 : 24 }}pt">
                {!! $renderNarrative($sec) !!}
            </div>
            @php $firstBox = false; @endphp
        @endif
    @endforeach
</div>

{{-- ============ 7. REFLEKSI, KETIDAKHADIRAN & TANDA TANGAN ============ --}}
<div>
    @if($tenant->isReportSectionEnabled('enable_teacher_reflection', true))
        {!! $renderNarrative([
            'enabled' => true,
            'title'   => 'Refleksi Guru',
            'color'   => '#fba9e4',
            'text'    => $report->teacher_reflection ?? null,
            'photos'  => [],
            'minH'    => 197.7,
            'rules'   => [9, 22, 12],
        ]) !!}
    @endif

    @if($tenant->isReportSectionEnabled('enable_parent_feedback', true))
        <div class="narr-wrap" style="margin-top:16pt">
            {!! $renderNarrative([
                'enabled' => true,
                'title'   => 'Refleksi Orang Tua',
                'color'   => '#ffd965',
                'text'    => $report->parent_feedback ?? null,
                'photos'  => [],
                'minH'    => 102.6,
                'rules'   => [6, 17, 14], // jumlah baris, jarak (pt), ukuran titik (pt)
            ]) !!}
        </div>
    @endif

    @if($hasPhysical)
        <table class="abs-wrap">
            <tr>
                <td width="25.6%">
                    <table class="abs-box">
                        <tr><td class="v">{{ (int) ($report->sick_days ?? 0) }} hari</td></tr>
                        <tr><td class="l">Sakit</td></tr>
                    </table>
                </td>
                <td width="13.4%"></td>
                <td width="22.6%">
                    <table class="abs-box">
                        <tr><td class="v">{{ (int) ($report->permit_days ?? 0) }} hari</td></tr>
                        <tr><td class="l">Izin</td></tr>
                    </table>
                </td>
                <td width="14.9%"></td>
                <td width="23.7%">
                    <table class="abs-box">
                        <tr><td class="v">{{ (int) ($report->absent_days ?? 0) }} hari</td></tr>
                        <tr><td class="l">Tanpa Keterangan</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    <div class="sig-date14">{{ $cityLabel }}, {!! $fill($reportDateText, 90) !!}</div>

    <table class="sig14">
        <tr>
            <td>
                <div class="sig-label">Orang Tua / Wali Murid</div>
                <div class="sig-space"></div>
                {!! $sig(null, 137) !!}
            </td>
            <td>
                <div class="sig-label">Guru Kelas</div>
                <div class="sig-space"></div>
                {!! $sig($homeroomTeacherName, 137) !!}
            </td>
        </tr>
    </table>

    <div class="mengetahui">
        Mengetahui,<br>
        Kepala {{ $tenant->name }}
    </div>
    <div class="sig-bottom">{!! $sig($headmasterName, 135) !!}</div>
</div>

{{-- ==================== 8. LEMBAR MUTASI LEMBAGA PAUD ==================== --}}
@if($tenant->isReportSectionEnabled('enable_mutation_sheet', false))
    <div class="pb-before">
        <div class="h-center h-12">KETERANGAN MUTASI LEMBAGA PAUD</div>

        <div class="mut-sub"><span class="n">1.</span>DATA KELUAR</div>
        <table class="mut-rows">
            <tr><td class="c-label">Nama Murid</td><td>: {!! $fill($student->full_name, 276) !!}</td></tr>
            <tr><td class="c-label">Nama Lembaga</td><td>: {!! $fill($tenant->name, 276) !!}</td></tr>
            <tr><td class="c-label">Kelompok yang Ditinggalkan</td><td>: {!! $fill(null, 276) !!}</td></tr>
            <tr><td class="c-label">Sebab-Sebab dan Alasan Keluar</td><td>: {!! $fill(null, 276) !!}</td></tr>
        </table>

        <div class="mut-date-r">{{ $cityLabel }}, {!! $fill($reportDateText, 269) !!}</div>
        <table class="mut-sign">
            <tr>
                <td>
                    <div class="blk" style="width:160pt">
                        <div class="lbl">Kepala PAUD</div>
                        <div class="ln">({!! $sig($headmasterName, 145) !!})</div>
                    </div>
                </td>
                <td class="blk-r">
                    <div class="blk" style="width:160pt;">
                        <div class="lbl">Orang Tua / Wali</div>
                        <div class="ln">({!! $sig(null, 145) !!})</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="mut-sub"><span class="n">2.</span>DATA MASUK</div>
        <table class="mut-rows m2">
            <tr><td class="c-label">Nama Murid</td><td>: {!! $fill(null, 332) !!}</td></tr>
            <tr><td class="c-label">Nama Lembaga</td><td>: {!! $fill(null, 332) !!}</td></tr>
            <tr><td class="c-label">Tanggal Masuk</td><td>: {!! $fill(null, 332) !!}</td></tr>
            <tr><td class="c-label">Di Kelompok</td><td>: {!! $fill(null, 332) !!}</td></tr>
            <tr><td class="c-label">Tahun Pelajaran</td><td>: {!! $fill(null, 332) !!}</td></tr>
        </table>

        <div class="mut-date-c">{{ $cityLabel }}, {!! $fill($reportDateText, 140) !!}</div>
        <div class="mut-kepala-c">Kepala PAUD</div>
        <div class="mut-line-c">({!! $sig($headmasterName, 145) !!})</div>
    </div>
@endif

</body>
</html>
