<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Impor data Dapodik — {{ $tenant->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 28px 16px; background: #f3f7f5; color: #172b25; font: 15px/1.55 Arial, sans-serif; }
        main { max-width: 980px; margin: 0 auto; }
        a { color: #047857; text-decoration: none; }
        .back { display: inline-block; margin-bottom: 16px; font-weight: 700; }
        .card { background: #fff; border: 1px solid #dce8e2; border-radius: 16px; padding: 22px; margin: 16px 0; box-shadow: 0 5px 18px #183b2a0a; }
        h1 { margin: 0 0 6px; font-size: 25px; }
        h2 { margin: 0 0 12px; font-size: 18px; }
        .muted { color: #5c7168; }
        .warning { padding: 13px 15px; border-radius: 10px; background: #fff7df; color: #76580a; border: 1px solid #f0d98f; }
        .success { padding: 13px 15px; border-radius: 10px; background: #e9f8ef; color: #126338; border: 1px solid #b8e2c8; margin: 12px 0; }
        .error { padding: 13px 15px; border-radius: 10px; background: #fff0f0; color: #8b2525; border: 1px solid #f1c6c6; margin: 12px 0; }
        label { display: block; font-weight: 700; margin: 14px 0 6px; }
        input[type=file], input[type=text] { width: 100%; border: 1px solid #cddbd4; border-radius: 9px; padding: 11px; background: white; }
        button { border: 0; border-radius: 9px; padding: 11px 16px; background: #047857; color: white; font-weight: 700; cursor: pointer; margin-top: 16px; }
        button.secondary { background: #52665d; }
        button.danger { background: #a43434; }
        .grid { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit,minmax(180px,1fr)); margin: 12px 0; }
        .stat { border: 1px solid #e0eae5; border-radius: 10px; padding: 12px; background: #fbfdfc; }
        .stat strong { display: block; font-size: 22px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
        th, td { padding: 9px 10px; border-bottom: 1px solid #e5ece8; text-align: left; vertical-align: top; }
        th { background: #f3f7f5; }
        ul { margin: 8px 0; padding-left: 22px; }
        code { background: #eef4f0; border-radius: 4px; padding: 2px 4px; }
    </style>
</head>
<body>
<main>
    <a class="back" href="{{ url('/app/' . $tenant->slug) }}">← Kembali ke /app</a>
    <section class="card">
        <h1>Impor Dapodik</h1>
        <div class="muted">{{ $tenant->name }} · NPSN {{ $tenant->npsn }}</div>
        <p>Ambil data Dapodik melalui helper lokal atau gunakan unggah CSV sebagai cadangan. Sistem mencocokkan murid memakai ID Dapodik, menautkan rombel memakai ID rombel, dan membatasi perubahan ke lembaga ini.</p>
        <div class="warning"><strong>Perlindungan:</strong> pratinjau tidak mengubah data. Saat diterapkan, data yang tidak ada di CSV tidak dihapus; nomor WhatsApp orang tua, foto, status murid, dan rapor yang sudah ada tidak ditimpa.</div>

        <div style="margin-top:14px;padding:14px;border:1px solid #dce8e2;border-radius:10px;background:#fbfdfc">
            <strong>Pengaturan koneksi</strong>
            <p style="margin:6px 0">NPSN sumber harus sama dengan NPSN lembaga di atas. Ubah NPSN melalui <em>Profil &amp; Pengaturan Rapor</em> bila perlu.</p>
            <p style="margin:6px 0">Key Web Service Dapodik <strong>tidak disimpan atau dikirim ke RaporPAUD</strong>. Masukkan key hanya pada konektor lokal di PC operator. VPS tidak terhubung langsung ke Web Service Dapodik.</p>
        </div>

        @if (session('status')) <div class="success">{{ session('status') }}</div> @endif
        @if (session('error')) <div class="error">{{ session('error') }}</div> @endif
        @if ($errors->any())
            <div class="error"><strong>Periksa berkas:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if ($helperLaunchUrl)
            <div class="success" style="margin-top:14px">
                <strong>Sesi helper siap (berlaku 5 menit).</strong>
                <p>Pastikan helper Windows sudah terpasang. Key Web Service dimasukkan di helper, bukan di halaman ini.</p>
                <a href="{{ $helperLaunchUrl }}" style="font-weight:700">Buka helper lokal RaporPAUD</a>
            </div>
        @endif
    </section>

    @if (! $preview)
        <section class="card">
            <h2>1. Impor langsung dari Dapodik</h2>
            <p class="muted">Helper lokal berjalan di PC operator, memeriksa NPSN lalu mengirim hanya data yang dipilih ke pratinjau di aplikasi.</p>
            <form method="post" action="{{ route('app.dapodik-import', ['tenant' => $tenant->slug]) }}">
                @csrf
                <input type="hidden" name="action" value="start_helper">
                <label style="display:flex;align-items:center;gap:8px;font-weight:400">
                    <input type="checkbox" name="datasets[]" value="classes" checked>
                    Rombel / kelompok kelas
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-weight:400">
                    <input type="checkbox" name="datasets[]" value="students" checked>
                    Murid (memerlukan rombel untuk pemetaan)
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-weight:400">
                    <input type="checkbox" name="datasets[]" value="school">
                    Profil sekolah (nama, alamat, telepon sekolah, nama pimpinan; logo tetap diunggah manual)
                </label>
                <label style="display:flex;align-items:center;gap:8px;font-weight:400">
                    <input type="checkbox" name="datasets[]" value="teachers">
                    Guru/PTK (ID Dapodik dan nama; perlu ditautkan ke akun guru yang sudah ada)
                </label>
                <button type="submit">Mulai impor dari Dapodik</button>
            </form>
            <p class="muted">Guru/PTK tidak membuat akun/password otomatis. Akun guru aplikasi tetap perlu dipetakan operator setelah pratinjau.</p>
            <p class="muted">Untuk pemasangan wizard, <a href="{{ route('app.dapodik-helper.installer-download', ['tenant' => $tenant->slug]) }}" style="font-weight:700">unduh installer Windows (.exe)</a>. Paket ZIP manual tetap tersedia <a href="{{ route('app.dapodik-helper.download', ['tenant' => $tenant->slug]) }}" style="font-weight:700">di sini</a>.</p>
            <p class="muted"><strong>Installer uji staging belum ditandatangani code-signing.</strong> Installer ini dipin ke origin HTTPS staging. Pasang hanya file yang diunduh dari aplikasi resmi dan telah ditinjau; key Web Service tidak disertakan.</p>
        </section>

        <details class="card">
            <summary style="font-weight:700;cursor:pointer">Impor CSV lokal (cadangan selama helper diuji)</summary>
            <p class="muted">Gunakan pasangan CSV yang baru diekspor oleh skrip konektor di folder lokal operator. Berkas harus memiliki kolom <code>NPSN Dapodik</code>, <code>ID Dapodik</code>, dan <code>ID Rombel Dapodik</code>; CSV lama tanpa kolom tersebut belum didukung.</p>
            <form method="post" enctype="multipart/form-data" action="{{ route('app.dapodik-import', ['tenant' => $tenant->slug]) }}">
                @csrf
                <input type="hidden" name="action" value="preview">
                <label for="class_csv">CSV rombel/kelas</label>
                <input id="class_csv" type="file" name="class_csv" accept=".csv,text/csv" required>
                <label for="student_csv">CSV murid</label>
                <input id="student_csv" type="file" name="student_csv" accept=".csv,text/csv" required>
                <button type="submit">Buat pratinjau (belum menerapkan perubahan)</button>
            </form>
        </details>
    @else
        <section class="card">
            <h2>2. Ringkasan pratinjau</h2>
            @if (in_array('classes', $preview['datasets'], true) || in_array('students', $preview['datasets'], true))
                <p class="muted">Tahun/semester aktif: <strong>{{ $preview['period_name'] ?: 'belum diatur' }}</strong></p>
            @endif
            <div class="grid">
                @if (in_array('classes', $preview['datasets'], true))
                    <div class="stat"><strong>{{ $preview['class_count'] }}</strong>baris rombel</div>
                    <div class="stat"><strong>{{ $preview['classes']['new'] }}</strong>rombel baru</div>
                    <div class="stat"><strong>{{ $preview['classes']['update'] }}</strong>rombel cocok untuk diperbarui</div>
                @endif
                @if (in_array('students', $preview['datasets'], true))
                    <div class="stat"><strong>{{ $preview['student_count'] }}</strong>baris murid</div>
                    <div class="stat"><strong>{{ $preview['students']['new'] }}</strong>murid baru</div>
                    <div class="stat"><strong>{{ $preview['students']['update'] }}</strong>murid cocok untuk diperbarui</div>
                @endif
                @if (in_array('teachers', $preview['datasets'], true))
                    <div class="stat"><strong>{{ count($preview['teachers']) }}</strong>Guru/PTK untuk pemetaan</div>
                @endif
                <div class="stat"><strong>{{ count($preview['errors']) }}</strong>konflik/kesalahan</div>
            </div>

            @if ($preview['school'])
                <h3>Pratinjau profil sekolah (nilai kosong tidak menghapus data lama)</h3>
                <div style="overflow-x:auto"><table>
                    <thead><tr><th>Field</th><th>Saat ini</th><th>Dari Dapodik</th></tr></thead>
                    <tbody>
                        <tr><td>Nama sekolah</td><td>{{ $tenant->name ?: '—' }}</td><td>{{ $preview['school']['name'] ?: '—' }}</td></tr>
                        <tr><td>Alamat</td><td>{{ $tenant->address ?: '—' }}</td><td>{{ $preview['school']['address'] ?: '—' }}</td></tr>
                        <tr><td>Telepon sekolah</td><td>{{ $tenant->phone ?: '—' }}</td><td>{{ $preview['school']['phone'] ?: '—' }}</td></tr>
                        <tr><td>Nama pimpinan</td><td>{{ $tenant->headmaster_name ?: '—' }}</td><td>{{ $preview['school']['headmaster_name'] ?: '—' }}</td></tr>
                    </tbody>
                </table></div>
                <p class="muted">NPSN tidak dapat diubah lewat impor. Logo sekolah tidak tersedia melalui Web Service dan harus diunggah manual.</p>
            @endif

            @if ($preview['errors'])
                <div class="error"><strong>Belum aman diterapkan. Perbaiki semua ini lalu unggah ulang:</strong>
                    <ul>@foreach ($preview['errors'] as $issue)<li>{{ $issue }}</li>@endforeach</ul>
                </div>
            @else
                <div class="success">Belum ada perubahan. Periksa contoh baris berikut sebelum menerapkan.</div>
            @endif

            @if ($preview['sample'])
                <div style="overflow-x:auto">
                    <table>
                        <thead><tr><th>Nama murid</th><th>Rombel</th><th>Rencana</th></tr></thead>
                        <tbody>@foreach ($preview['sample'] as $row)
                            <tr><td>{{ $row['nama'] }}</td><td>{{ $row['rombel'] ?: '—' }}</td><td>{{ $row['status'] }}</td></tr>
                        @endforeach</tbody>
                    </table>
                </div>
            @endif

            @if (! $preview['errors'])
                <form method="post" action="{{ route('app.dapodik-import', ['tenant' => $tenant->slug]) }}">
                    @csrf
                    <input type="hidden" name="action" value="apply">
                    @if (in_array('teachers', $preview['datasets'], true) && $preview['teachers'])
                        <h3>Tautkan Guru/PTK ke akun guru yang sudah ada</h3>
                        <p class="muted">Pemetaan hanya menyimpan ID PTK pada akun yang dipilih; nama akun dan data login tidak diubah. Lewati PTK yang bukan guru RaporPAUD atau tidak dapat dipastikan cocok.</p>
                        <div style="overflow-x:auto"><table>
                            <thead><tr><th>Nama dari Dapodik</th><th>ID PTK</th><th>Akun guru RaporPAUD</th></tr></thead>
                            <tbody>
                            @foreach ($preview['teachers'] as $teacher)
                                <tr>
                                    <td>{{ $teacher['name'] }}</td>
                                    <td><code>{{ $teacher['id'] }}</code></td>
                                    <td>
                                        <select name="teacher_map[{{ $teacher['id'] }}]" style="max-width:100%;padding:8px;border:1px solid #cddbd4;border-radius:8px">
                                            <option value="">Lewati / belum dipastikan</option>
                                            @foreach ($teacherAccounts as $account)
                                                <option value="{{ $account->id }}" @selected((string) old('teacher_map.' . $teacher['id'], $teacher['user_id']) === (string) $account->id)>
                                                    {{ $account->name }}{{ $account->dapodik_ptk_id === $teacher['id'] ? ' — sudah tertaut' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table></div>
                    @endif
                    <label for="confirm_npsn">Untuk menerapkan, ketik NPSN lembaga persis: {{ $tenant->npsn }}</label>
                    <input id="confirm_npsn" type="text" name="confirm_npsn" inputmode="numeric" autocomplete="off" required>
                    <button class="danger" type="submit">Terapkan pratinjau ini</button>
                </form>
            @endif
            <form method="post" action="{{ route('app.dapodik-import', ['tenant' => $tenant->slug]) }}">
                @csrf
                <input type="hidden" name="action" value="cancel">
                <button class="secondary" type="submit">Batalkan pratinjau</button>
            </form>
        </section>
    @endif
</main>
</body>
</html>
