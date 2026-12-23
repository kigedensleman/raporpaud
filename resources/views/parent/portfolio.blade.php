<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portofolio Anak — {{ $tenant->name }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f3f7f6;color:#17332e;font:15px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}.wrap{max-width:920px;margin:0 auto;padding:24px}.top{display:flex;justify-content:space-between;gap:16px;align-items:center;margin:12px 0 22px}.brand{color:#047857;font-size:12px;font-weight:750;text-transform:uppercase;letter-spacing:.08em}h1{margin:4px 0;font-size:26px}h2{font-size:19px;margin:0}.school{margin:0;color:#63756f}.logout{border:1px solid #cbd8d3;background:white;border-radius:9px;padding:9px 13px;font:600 14px system-ui;color:#17332e;cursor:pointer}.notice{background:#eff6ff;color:#1e40af;border-radius:12px;padding:14px 16px;margin:18px 0}.student{background:#fff;border:1px solid #d9e7e2;border-radius:16px;margin:18px 0;padding:20px;box-shadow:0 7px 24px #1231}.report{border-top:1px solid #e4ece9;margin-top:16px;padding-top:16px}.period{display:flex;justify-content:space-between;gap:12px;align-items:center}.badge{border-radius:99px;background:#dcfce7;color:#166534;padding:4px 10px;font-size:12px;font-weight:700;white-space:nowrap}.aspect{margin-top:15px}.aspect h3{font-size:14px;margin:0 0 5px;color:#31544b}.aspect p{white-space:pre-line;margin:0;color:#405a53}.gallery{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:10px}.gallery img{width:100%;aspect-ratio:1/1;object-fit:cover;border:1px solid #d9e7e2;border-radius:10px}@media(min-width:640px){.gallery{grid-template-columns:repeat(4,minmax(0,1fr))}}.empty{text-align:center;background:#fff;border:1px dashed #b9cbc4;border-radius:16px;padding:40px;color:#526862}
    </style>
</head>
<body>
    <main class="wrap">
        <header class="top">
            <div>
                <div class="brand">RaporPAUD · Portal Orang Tua</div>
                <h1>Portofolio anak</h1>
                <p class="school">{{ $tenant->name }}</p>
            </div>
            <form method="POST" action="{{ route('parent.logout', ['tenant' => $tenant->slug]) }}">
                @csrf
                <button class="logout" type="submit">Keluar</button>
            </form>
        </header>

        <div class="notice">Yang ditampilkan hanya rapor berstatus <strong>Final</strong> untuk nomor WhatsApp yang masuk. Foto hanya muncul setelah tersedia di penyimpanan privat; foto lama perlu dimigrasikan oleh pengelola terlebih dahulu.</div>

        @forelse ($portfolio as $student)
            <section class="student">
                <h2>{{ $student['name'] }}</h2>
                @forelse ($student['reports'] as $report)
                    <article class="report">
                        <div class="period">
                            <h3 style="margin:0">{{ $report['period'] }}</h3>
                            <span class="badge">Final{{ $report['report_date'] ? ' · ' . $report['report_date'] : '' }}</span>
                        </div>
                        @forelse ($report['sections'] as $section)
                            <div class="aspect">
                                <h3>{{ $section['label'] }}</h3>
                                @if ($section['narrative'])
                                    <p>{{ $section['narrative'] }}</p>
                                @endif
                                @if ($section['photos'])
                                    <div class="gallery">
                                        @foreach ($section['photos'] as $photo)
                                            <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" loading="lazy">
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p style="color:#63756f">Belum ada narasi yang tersimpan untuk periode ini.</p>
                        @endforelse
                    </article>
                @empty
                    <p>Belum ada rapor final.</p>
                @endforelse
            </section>
        @empty
            <div class="empty">
                <h2>Belum ada rapor final</h2>
                <p>Portofolio akan muncul setelah sekolah memfinalkan rapor.</p>
            </div>
        @endforelse
    </main>
</body>
</html>
