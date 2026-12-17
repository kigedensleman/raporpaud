<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Digital PAUD — Kurikulum Merdeka & Asisten Narasi Cerdas</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
        }
        a { text-decoration: none; }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }

        /* Navbar */
        header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .nav-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            max-width: 1100px;
            margin: 0 auto;
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand-logo {
            width: 36px; height: 36px;
            background-color: #059669;
            color: #ffffff;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-weight: bold; font-size: 18px;
        }
        .brand-title { font-weight: 700; font-size: 18px; color: #0f172a; }
        .brand-badge {
            font-size: 11px; font-weight: 600;
            background-color: #d1fae5; color: #047857;
            padding: 3px 9px; border-radius: 999px;
        }
        .btn-nav {
            background-color: #059669; color: #ffffff;
            padding: 9px 18px; border-radius: 8px;
            font-size: 14px; font-weight: 600;
            transition: background 0.2s;
        }
        .btn-nav:hover { background-color: #047857; }

        /* Hero */
        .hero {
            background: linear-gradient(180deg, #ecfdf5 0%, #f8fafc 100%);
            padding: 72px 20px 64px;
            text-align: center;
        }
        .hero-pill {
            display: inline-block;
            background-color: #d1fae5; color: #047857;
            font-size: 12px; font-weight: 700;
            padding: 6px 14px; border-radius: 999px;
            text-transform: uppercase; letter-spacing: 0.5px;
            margin-bottom: 18px;
        }
        .hero h1 {
            font-size: 36px; font-weight: 800; color: #0f172a;
            max-width: 780px; margin: 0 auto 20px; line-height: 1.25;
        }
        .hero p {
            font-size: 17px; color: #475569;
            max-width: 680px; margin: 0 auto 32px;
        }
        .hero-actions {
            display: flex; flex-wrap: wrap;
            justify-content: center; gap: 14px;
        }
        .btn-primary {
            background-color: #059669; color: #ffffff;
            padding: 14px 28px; border-radius: 10px;
            font-size: 15px; font-weight: 600;
            box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.2);
        }
        .btn-primary:hover { background-color: #047857; }
        .btn-secondary {
            background-color: #ffffff; color: #334155;
            border: 1px solid #cbd5e1;
            padding: 14px 28px; border-radius: 10px;
            font-size: 15px; font-weight: 600;
        }
        .btn-secondary:hover { background-color: #f1f5f9; }

        /* Features */
        .features { padding: 56px 20px; max-width: 1100px; margin: 0 auto; }
        .section-head { text-align: center; margin-bottom: 40px; }
        .section-head h2 { font-size: 26px; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
        .section-head p { color: #64748b; font-size: 15px; }
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 24px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 26px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .card-num {
            width: 40px; height: 40px;
            background-color: #d1fae5; color: #047857;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 17px;
            margin-bottom: 16px;
        }
        .card h3 { font-size: 18px; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
        .card p { font-size: 14px; color: #475569; }

        /* Footer */
        footer {
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 28px 20px;
            margin-top: 48px;
        }
        .footer-wrap {
            max-width: 1100px; margin: 0 auto;
            display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between;
            gap: 16px; font-size: 14px; color: #64748b;
        }
        .footer-links { display: flex; gap: 20px; }
        .footer-links a { color: #475569; font-weight: 500; }
        .footer-links a:hover { color: #059669; }
    </style>
</head>
<body>

    <header>
        <div class="nav-wrap">
            <div class="brand">
                <div class="brand-logo">R</div>
                <span class="brand-title">RaporPAUD</span>
                <span class="brand-badge">Kurikulum Merdeka</span>
            </div>
            <a href="{{ url('/app') }}" class="btn-nav">Login Sekolah &rarr;</a>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <span class="hero-pill">Solusi Administrasi Modern untuk KB, TK, RA &amp; SPS</span>
            <h1>Susun Narasi Rapor PAUD Lebih Cepat, Hangat, dan Siap Cetak</h1>
            <p>
                Ucapkan selamat tinggal pada proses ketik manual yang melelahkan. Cukup centang indikator capaian pembelajaran anak, biarkan asisten cerdas merangkai paragraf narasi alami, unggah foto kegiatan, dan unduh buku rapor PDF dalam hitungan detik.
            </p>
                        <div class="hero-actions">
                <a href="{{ url('/app') }}" class="btn-primary">Login Kepala PAUD &amp; Guru</a>
                <a href="{{ route('demo.login', 'kepala') }}" class="btn-secondary" style="border-color: #059669; color: #047857;">
                    Coba Demo (Kepala PAUD)
                </a>
                <a href="{{ route('demo.login', 'guru') }}" class="btn-secondary" style="border-color: #0284c7; color: #0369a1;">
                    Coba Demo (Guru Kelas)
                </a>
                <a href="#" id="wa-btn" target="_blank" class="btn-secondary">Daftar Lembaga Baru</a>
            </div>

        </div>
    </section>

    <section class="features">
        <div class="section-head">
            <h2>Dirancang Khusus untuk Memudahkan Guru &amp; Kepala PAUD</h2>
            <p>Seluruh elemen Capaian Pembelajaran Fase Fondasi telah tersusun rapi sesuai panduan terbaru.</p>
        </div>
        <div class="grid-3">
            <div class="card">
                <div class="card-num">1</div>
                <h3>Asisten Penyusun Narasi Cerdas</h3>
                <p>Guru cukup mencentang indikator yang sudah berkembang dan yang perlu stimulasi. Sistem otomatis menyusun paragraf deskripsi yang personal menggunakan nama panggilan anak.</p>
            </div>
            <div class="card">
                <div class="card-num">2</div>
                <h3>Dokumentasi Foto &amp; Sampul Otomatis</h3>
                <p>Unggah foto kegiatan anak langsung dari HP atau laptop. Ukuran foto otomatis dioptimalkan dan disusun rapi dalam format buku rapor A4 lengkap dengan sampul dan kop lembaga.</p>
            </div>
            <div class="card">
                <div class="card-num">3</div>
                <h3>Kelola Sekelas dalam Satu Klik</h3>
                <p>Impor data peserta didik dari Excel/CSV dalam hitungan detik, atur rombongan belajar per wali kelas, dan siapkan draf rapor seluruh siswa satu kelas sekaligus.</p>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-wrap">
            <p>&copy; {{ date('Y') }} Rapor Digital PAUD. Seluruh hak cipta dilindungi.</p>
            <div class="footer-links">
                <a href="{{ url('/app') }}">Portal Sekolah</a>
                <a href="{{ url('/admin') }}">Pengelola Pusat</a>
            </div>
        </div>
    </footer>

    <script>
        const waNumber = '6289649159955'; // Ganti dengan nomor WhatsApp Anda
        const waText = encodeURIComponent('Halo Admin, saya tertarik mendaftarkan lembaga PAUD kami untuk uji coba Rapor Digital PAUD.');
        document.getElementById('wa-btn').href = 'https://' + 'wa.me/' + waNumber + '?text=' + waText;
    </script>

</body>
</html>
