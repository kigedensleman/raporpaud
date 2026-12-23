<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $landing['brand_name'] }} — Kurikulum Merdeka &amp; Asisten Narasi Cerdas</title>
    <meta name="description" content="Susun narasi rapor PAUD Kurikulum Merdeka lebih cepat, hangat, dan siap cetak A4 PDF lengkap dengan dokumentasi foto kegiatan anak.">

    <!-- Pratinjau saat tautan dibagikan ke grup WhatsApp / Media Sosial -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $landing['brand_name'] }} — Susun Narasi Rapor Lebih Cepat">
    <meta property="og:description" content="Cukup centang indikator capaian pembelajaran Fase Fondasi, narasi hangat otomatis tersusun & siap unduh PDF A4. Coba demo gratis!">

    <!-- Font ramah & modern (tetap cepat dengan fallback sistem) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --emerald-600: {{ $landing['primary_color'] }};
            --emerald-700: {{ $landing['primary_hover_color'] }};
            --emerald-50: #ecfdf5;
            --emerald-100: #d1fae5;
            --sky-50: #f0f9ff;
            --sky-100: #e0f2fe;
            --sky-600: #0284c7;
            --sky-700: #0369a1;
            --amber-50: #fffbeb;
            --amber-100: #fef3c7;
            --amber-600: #d97706;
            --slate-50: #f8fafc;
            --slate-100: #f1f5f9;
            --slate-200: #e2e8f0;
            --slate-300: #cbd5e1;
            --slate-500: #64748b;
            --slate-600: #475569;
            --slate-700: #334155;
            --slate-900: #0f172a;
            --radius-md: 10px;
            --radius-lg: 16px;
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.05);
            --shadow-md: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 4px 10px -4px rgba(15, 23, 42, 0.04);
            --shadow-emerald: 0 8px 20px -4px rgba(5, 150, 105, 0.3);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--slate-50);
            color: var(--slate-700);
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1120px; margin: 0 auto; padding: 0 20px; }
        section[id] { scroll-margin-top: 72px; }
        #beranda { scroll-margin-top: 0; }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: var(--radius-md);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            border: 1.5px solid transparent;
            transition: transform 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }
        .btn:hover { transform: translateY(-2px); }
        .btn:active { transform: translateY(0); }
        .btn-primary {
            background-color: var(--emerald-600);
            color: #ffffff;
            box-shadow: var(--shadow-emerald);
        }
        .btn-primary:hover { background-color: var(--emerald-700); }
        .btn-outline {
            background-color: #ffffff;
            color: var(--slate-700);
            border-color: var(--slate-300);
        }
        .btn-outline:hover { background-color: var(--slate-100); border-color: var(--slate-500); }
        .btn-sky {
            background-color: var(--sky-600);
            color: #ffffff;
            box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.28);
        }
        .btn-sky:hover { background-color: var(--sky-700); }
        .btn-white {
            background-color: #ffffff;
            color: var(--emerald-700);
        }
        .btn-white:hover { background-color: var(--emerald-50); }
        .btn-sm { padding: 9px 16px; font-size: 14px; border-radius: 9px; }

        /* Navbar Desktop */
        header {
            background-color: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--slate-200);
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .nav-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 20px;
            max-width: 1120px;
            margin: 0 auto;
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand-logo {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, var(--emerald-600), #10b981);
            color: #ffffff;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 18px;
            box-shadow: 0 4px 10px rgba(5, 150, 105, 0.25);
        }
        .brand-logo-image { width: 38px; height: 38px; object-fit: contain; border-radius: 10px; }
        .brand-title { font-weight: 800; font-size: 18px; color: var(--slate-900); letter-spacing: -0.02em; }
        .brand-badge {
            font-size: 11px; font-weight: 700;
            background-color: var(--emerald-100); color: var(--emerald-700);
            padding: 3px 10px; border-radius: 999px;
        }
        .nav-links { display: flex; align-items: center; gap: 24px; font-size: 14px; font-weight: 600; color: var(--slate-600); }
        .nav-links a:hover { color: var(--emerald-600); }
        .nav-auth-form { display: inline-flex; }
        .landing-alert { position: relative; z-index: 60; padding: 10px 18px; text-align: center; background: #fff7ed; color: #9a3412; border-bottom: 1px solid #fed7aa; font-weight: 600; }

        /* Hero 2-Kolom + Pattern Halus */
        .hero {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 12% 18%, rgba(16, 185, 129, 0.12), transparent 36%),
                radial-gradient(circle at 88% 22%, rgba(251, 191, 36, 0.14), transparent 32%),
                linear-gradient(180deg, #ecfdf5 0%, var(--slate-50) 100%);
            padding: 64px 0 72px;
        }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.08fr 0.92fr;
            gap: 44px;
            align-items: center;
        }
        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background-color: #ffffff;
            border: 1px solid var(--emerald-100);
            color: var(--emerald-700);
            font-size: 12px; font-weight: 700;
            padding: 6px 14px; border-radius: 999px;
            margin-bottom: 18px;
            box-shadow: var(--shadow-sm);
        }
        .hero-dot { width: 8px; height: 8px; border-radius: 50%; background-color: var(--emerald-600); }
        .hero h1 {
            font-size: 40px; font-weight: 800; color: var(--slate-900);
            line-height: 1.2; letter-spacing: -0.025em;
            margin-bottom: 18px;
        }
        .hero h1 .highlight {
            color: var(--emerald-600);
            position: relative;
        }
        .hero-desc {
            font-size: 16.5px; color: var(--slate-600);
            margin-bottom: 28px;
            max-width: 540px;
        }
        .hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 22px; }
        .hero-meta {
            display: flex; flex-wrap: wrap; gap: 18px;
            font-size: 13px; color: var(--slate-600); font-weight: 500;
        }
        .hero-meta span { display: inline-flex; align-items: center; gap: 6px; }
        .hero-meta svg { color: var(--emerald-600); flex-shrink: 0; }

        /* Mini Simulator Card */
        .sim-card {
            background: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: 20px;
            padding: 22px;
            box-shadow: var(--shadow-md);
        }
        .sim-top {
            display: flex; align-items: center; justify-content: space-between;
            padding-bottom: 12px; margin-bottom: 14px;
            border-bottom: 1px dashed var(--slate-200);
        }
        .sim-dots { display: flex; gap: 6px; }
        .sim-dots i { width: 10px; height: 10px; border-radius: 50%; display: block; }
        .sim-dots i:nth-child(1) { background: #fca5a5; }
        .sim-dots i:nth-child(2) { background: #fcd34d; }
        .sim-dots i:nth-child(3) { background: #6ee7b7; }
        .sim-badge {
            font-size: 11px; font-weight: 700;
            background: var(--amber-100); color: var(--amber-600);
            padding: 3px 9px; border-radius: 999px;
        }
        .sim-label { display: block; font-size: 12px; font-weight: 700; color: var(--slate-600); margin-bottom: 6px; }
        .sim-input {
            width: 100%;
            padding: 9px 12px;
            border: 1.5px solid var(--slate-200);
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            color: var(--slate-900);
            margin-bottom: 14px;
            outline: none;
            transition: border-color 0.15s;
        }
        .sim-input:focus { border-color: var(--emerald-600); }
        .sim-checks { display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; }
        .sim-check {
            display: flex; align-items: flex-start; gap: 9px;
            font-size: 13px; color: var(--slate-700);
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            padding: 9px 11px; border-radius: 9px;
            cursor: pointer;
            transition: border-color 0.15s, background-color 0.15s;
        }
        .sim-check:hover { border-color: var(--emerald-600); background: var(--emerald-50); }
        .sim-check input { accent-color: var(--emerald-600); margin-top: 3px; cursor: pointer; }
        .sim-output {
            background: var(--emerald-50);
            border: 1px solid var(--emerald-100);
            border-left: 4px solid var(--emerald-600);
            border-radius: 10px;
            padding: 13px 14px;
        }
        .sim-output-head {
            display: flex; align-items: center; justify-content: space-between;
            font-size: 11px; font-weight: 700; color: var(--emerald-700);
            text-transform: uppercase; letter-spacing: 0.04em;
            margin-bottom: 6px;
        }
        .sim-output p { font-size: 13.5px; color: var(--slate-900); line-height: 1.55; }

        /* Strip 3 Elemen Kurikulum Merdeka */
        .cp-strip {
            background: #ffffff;
            border-top: 1px solid var(--slate-200);
            border-bottom: 1px solid var(--slate-200);
            padding: 20px 0;
        }
        .cp-wrap {
            display: flex; flex-wrap: wrap;
            align-items: center; justify-content: center;
            gap: 12px 28px;
            font-size: 13.5px; font-weight: 600; color: var(--slate-600);
        }
        .cp-title { color: var(--slate-500); font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em; }
        .cp-item { display: inline-flex; align-items: center; gap: 7px; color: var(--slate-900); }
        .cp-dot { width: 8px; height: 8px; border-radius: 50%; }

        /* Section Umum */
        .section { padding: 68px 0; }
        .section-alt { background-color: #ffffff; border-top: 1px solid var(--slate-200); border-bottom: 1px solid var(--slate-200); }
        .section-head { text-align: center; max-width: 650px; margin: 0 auto 44px; }
        .section-eyebrow {
            display: inline-block; font-size: 12px; font-weight: 700;
            color: var(--emerald-700); text-transform: uppercase; letter-spacing: 0.06em;
            margin-bottom: 8px;
        }
        .section-head h2 { font-size: 28px; font-weight: 800; color: var(--slate-900); letter-spacing: -0.02em; margin-bottom: 10px; }
        .section-head p { color: var(--slate-500); font-size: 15.5px; }

        /* Features Grid */
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 24px;
        }
        .card {
            background: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
            border-color: var(--emerald-100);
        }
        .card-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: 18px;
        }
        .icon-emerald { background: var(--emerald-100); color: var(--emerald-700); }
        .icon-amber { background: var(--amber-100); color: var(--amber-600); }
        .icon-sky { background: var(--sky-100); color: var(--sky-700); }
        .card h3 { font-size: 18px; font-weight: 700; color: var(--slate-900); margin-bottom: 8px; }
        .card p { font-size: 14.5px; color: var(--slate-600); }

        /* Cara Kerja (Steps) */
        .steps {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px;
            position: relative;
        }
        .step { text-align: center; padding: 12px; }
        .step-num {
            width: 44px; height: 44px; margin: 0 auto 16px;
            border-radius: 50%;
            background: var(--emerald-600); color: #ffffff;
            font-weight: 800; font-size: 17px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 0 0 6px var(--emerald-50);
        }
        .step h3 { font-size: 17px; font-weight: 700; color: var(--slate-900); margin-bottom: 6px; }
        .step p { font-size: 14px; color: var(--slate-600); max-width: 300px; margin: 0 auto; }

        /* Demo Sandbox Cards */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            max-width: 880px;
            margin: 0 auto;
        }
        .demo-card {
            background: #ffffff;
            border: 1.5px solid var(--slate-200);
            border-radius: var(--radius-lg);
            padding: 30px;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .demo-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }
        .demo-card.is-kepala { border-top: 4px solid var(--emerald-600); }
        .demo-card.is-guru { border-top: 4px solid var(--sky-600); }
        .demo-tag {
            display: inline-block; align-self: flex-start;
            font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
            padding: 4px 10px; border-radius: 999px; margin-bottom: 12px;
        }
        .is-kepala .demo-tag { background: var(--emerald-100); color: var(--emerald-700); }
        .is-guru .demo-tag { background: var(--sky-100); color: var(--sky-700); }
        .demo-card h3 { font-size: 20px; font-weight: 800; color: var(--slate-900); margin-bottom: 8px; }
        .demo-card p { font-size: 14px; color: var(--slate-600); margin-bottom: 18px; }
        .demo-list { list-style: none; margin-bottom: 24px; flex: 1; display: flex; flex-direction: column; gap: 8px; }
        .demo-list li { display: flex; align-items: flex-start; gap: 8px; font-size: 13.5px; color: var(--slate-700); }
        .demo-list svg { flex-shrink: 0; margin-top: 3px; }
        .is-kepala .demo-list svg { color: var(--emerald-600); }
        .is-guru .demo-list svg { color: var(--sky-600); }

        /* FAQ Accordion (Pure HTML) */
        .faq-wrap { max-width: 760px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
        details.faq-item {
            background: #ffffff;
            border: 1px solid var(--slate-200);
            border-radius: 12px;
            padding: 18px 20px;
            transition: border-color 0.2s;
        }
        details.faq-item[open] { border-color: var(--emerald-600); box-shadow: var(--shadow-sm); }
        details.faq-item summary {
            font-weight: 700; font-size: 15px; color: var(--slate-900);
            cursor: pointer; list-style: none;
            display: flex; align-items: center; justify-content: space-between; gap: 14px;
        }
        details.faq-item summary::-webkit-details-marker { display: none; }
        details.faq-item summary::after {
            content: "+"; font-size: 20px; font-weight: 600; color: var(--emerald-600);
            transition: transform 0.2s;
        }
        details.faq-item[open] summary::after { content: "−"; }
        details.faq-item p { margin-top: 12px; font-size: 14.5px; color: var(--slate-600); }

        /* Bottom CTA Banner */
        .cta-banner {
            background: linear-gradient(135deg, var(--emerald-700) 0%, #0d9488 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 48px 32px;
            text-align: center;
            box-shadow: var(--shadow-md);
        }
        .cta-banner h2 { font-size: 28px; font-weight: 800; margin-bottom: 10px; letter-spacing: -0.02em; }
        .cta-banner p { font-size: 15.5px; color: #d1fae5; max-width: 580px; margin: 0 auto 26px; }
        .cta-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
        .btn-ghost-white {
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.45);
        }
        .btn-ghost-white:hover { background: rgba(255, 255, 255, 0.24); }

        /* Footer */
        footer {
            background-color: #ffffff;
            border-top: 1px solid var(--slate-200);
            padding: 28px 20px;
            margin-top: 64px;
        }
        .footer-wrap {
            max-width: 1120px; margin: 0 auto;
            display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between;
            gap: 16px; font-size: 14px; color: var(--slate-500);
        }
        .footer-links { display: flex; flex-wrap: wrap; gap: 20px; }
        .footer-links a { color: var(--slate-600); font-weight: 500; }
        .footer-links a:hover { color: var(--emerald-600); }

        /* =========================================================
           Bottom Navigation Bar ala Android (Material Design 3)
           Sembunyi di desktop, muncul otomatis di layar <= 900px
           ========================================================= */
        /* .bottom-nav {
            display: none;
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 60;
            background-color: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-top: 1px solid var(--slate-200);
            box-shadow: 0 -4px 20px rgba(15, 23, 42, 0.08);
            padding: 8px 6px calc(8px + env(safe-area-inset-bottom, 0px));
            justify-content: space-around;
            align-items: center;
        } */
        .bottom-nav-item {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            color: var(--slate-500);
            font-size: 11px;
            font-weight: 600;
            line-height: 1.2;
            padding: 2px 0;
            -webkit-tap-highlight-color: transparent;
            transition: color 0.18s ease;
        }
        .bottom-nav-item span {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .bottom-nav-icon {
            width: 52px;
            height: 30px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: transparent;
            transition: background-color 0.22s ease, transform 0.16s ease;
        }
        .bottom-nav-item:active .bottom-nav-icon {
            transform: scale(0.92);
        }
        .bottom-nav-item.is-active {
            color: var(--emerald-700);
            font-weight: 700;
        }
        .bottom-nav-item.is-active .bottom-nav-icon {
            background-color: var(--emerald-100);
        }

        /* Responsif */
        @media (max-width: 900px) {
            .nav-links { display: none; }
            .bottom-nav { display: flex; }
            footer { padding-bottom: calc(92px + env(safe-area-inset-bottom, 0px)); }
            .hero-grid { grid-template-columns: 1fr; gap: 36px; }
            .hero { padding: 48px 0 56px; }
            .hero h1 { font-size: 32px; }
            .steps, .grid-2 { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .brand-badge { display: none; }
            .hero h1 { font-size: 27px; }
            .hero-actions .btn, .cta-actions .btn { width: 100%; }
            .section { padding: 52px 0; }
            .section-head h2, .cta-banner h2 { font-size: 23px; }
            .cta-banner { padding: 36px 22px; }
            .footer-wrap { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>

    @if (session('error'))
        <div class="landing-alert" role="alert">{{ session('error') }}</div>
    @endif

    <header>
        <div class="nav-wrap">
            <a href="#beranda" class="brand">
                @if (filled($landing['logo_url']))
                    <img class="brand-logo-image" src="{{ $landing['logo_url'] }}" alt="Logo {{ $landing['brand_name'] }}">
                @else
                    <div class="brand-logo">{{ $landing['logo_text'] }}</div>
                @endif
                <span class="brand-title">{{ $landing['brand_name'] }}</span>
                @if (filled($landing['brand_badge']))
                    <span class="brand-badge">{{ $landing['brand_badge'] }}</span>
                @endif
            </a>
            <nav class="nav-links" aria-label="Navigasi utama">
                <a href="#fitur">Fitur</a>
                <a href="#cara-kerja">Cara Kerja</a>
                <a href="#demo">Coba Demo</a>
                <a href="#faq">FAQ</a>
            </nav>
            @auth
                @if (auth()->user()?->role === 'tenant_admin')
                    <a href="{{ route('member.home') }}" class="btn btn-outline btn-sm">Area Member</a>
                @endif
                <form method="POST" action="{{ route('landing.logout') }}" class="nav-auth-form">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Keluar</button>
                </form>
            @else
                <a href="{{ route('member.login') }}" class="btn btn-outline btn-sm">Masuk</a>
                <a href="{{ route('member.register') }}" class="btn btn-primary btn-sm">Daftar Gratis</a>
            @endauth
        </div>
    </header>

    <main>
        <!-- Hero Section -->
        <section id="beranda" class="hero">
            <div class="container hero-grid">
                <div>
                    <span class="hero-pill">
                        <span class="hero-dot"></span>
                        {{ $landing['hero_pill'] }}
                    </span>
                    <h1>{{ $landing['hero_title'] }}</h1>
                    <p class="hero-desc">{{ $landing['hero_description'] }}</p>
                    <div class="hero-actions">
                        <a href="{{ route('member.register') }}" class="btn btn-primary">Buat Akun Member Gratis &rarr;</a>
                        <a href="#demo" class="btn btn-outline">Coba Demo</a>
                    </div>
                    <p class="hero-meta" style="margin-top:-10px">Akun gratis tidak otomatis mengaktifkan trial, langganan, atau layanan berbayar.</p>
                    <div class="hero-meta">
                        <span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            Bisa lewat HP &amp; Laptop
                        </span>
                        <span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            Format PDF A4 + Sampul
                        </span>
                        <span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            Tanpa Install Aplikasi
                        </span>
                    </div>
                </div>

                <!-- Mini-Simulator Narasi Rapor Interaktif -->
                <div class="sim-card" aria-label="Simulasi penyusun narasi rapor">
                    <div class="sim-top">
                        <div class="sim-dots" aria-hidden="true"><i></i><i></i><i></i></div>
                        <span class="sim-badge">Coba Langsung ✨</span>
                    </div>
                    <label for="sim-name" class="sim-label">Nama Panggilan Anak</label>
                    <input type="text" id="sim-name" class="sim-input" value="Aisyah" maxlength="25" placeholder="Contoh: Aisyah">

                    <span class="sim-label">Centang Indikator Capaian</span>
                    <div class="sim-checks">
                        <label class="sim-check">
                            <input type="checkbox" class="sim-opt" data-type="good" data-text="terbiasa mengucapkan salam dan berdoa sebelum berkegiatan" checked>
                            <span>Berdoa &amp; mengucapkan salam sebelum berkegiatan</span>
                        </label>
                        <label class="sim-check">
                            <input type="checkbox" class="sim-opt" data-type="good" data-text="mulai mandiri merapikan mainan dan alat belajarnya sendiri" checked>
                            <span>Mandiri merapikan mainan setelah bermain</span>
                        </label>
                        <label class="sim-check">
                            <input type="checkbox" class="sim-opt" data-type="good" data-text="antusias menceritakan karya serta mengenal pola warna lewat balok">
                            <span>Antusias bercerita &amp; mengenal pola warna</span>
                        </label>
                        <label class="sim-check">
                            <input type="checkbox" class="sim-opt" data-type="stim" data-text="terus berlatih menunggu giliran saat bermain bersama teman" checked>
                            <span>Perlu stimulasi: sabar menunggu giliran bermain</span>
                        </label>
                    </div>

                    <div class="sim-output">
                        <div class="sim-output-head">
                            <span>Hasil Narasi Otomatis</span>
                            <span>Siap Cetak</span>
                        </div>
                        <p id="sim-result"></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Strip Elemen Capaian Pembelajaran -->
        <div class="cp-strip">
            <div class="container cp-wrap">
                <span class="cp-title">Selaras Fase Fondasi:</span>
                <span class="cp-item"><i class="cp-dot" style="background:#059669"></i>Nilai Agama &amp; Budi Pekerti</span>
                <span class="cp-item"><i class="cp-dot" style="background:#d97706"></i>Jati Diri</span>
                <span class="cp-item"><i class="cp-dot" style="background:#0284c7"></i>Dasar Literasi, Matematika, Sains &amp; Seni</span>
            </div>
        </div>

        <!-- Fitur Utama -->
        <section id="fitur" class="section">
            <div class="container">
                <div class="section-head">
                    <span class="section-eyebrow">Fitur Unggulan</span>
                    <h2>Dirancang Khusus untuk Guru &amp; Operator Sekolah</h2>
                    <p>Semua kebutuhan penyusunan rapor semester tersusun rapi dalam satu tempat yang mudah dipahami.</p>
                </div>
                <div class="grid-3">
                    <div class="card">
                        <div class="card-icon icon-emerald" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                        </div>
                        <h3>Asisten Penyusun Narasi Cerdas</h3>
                        <p>Cukup centang indikator yang sudah berkembang dan yang perlu stimulasi. Sistem merangkai paragraf personal menggunakan nama panggilan anak dan tetap bisa Anda sunting sesuai kebutuhan.</p>
                    </div>
                    <div class="card">
                        <div class="card-icon icon-amber" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                        </div>
                        <h3>Dokumentasi Foto &amp; Sampul Otomatis</h3>
                        <p>Unggah foto kegiatan anak langsung dari galeri HP atau laptop. Ukuran foto otomatis dioptimalkan dan disusun rapi ke dalam buku rapor A4 lengkap dengan sampul dan kop lembaga.</p>
                    </div>
                    <div class="card">
                        <div class="card-icon icon-sky" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <h3>Kelola Sekelas dalam Satu Klik</h3>
                        <p>Impor data peserta didik dari Excel/CSV dalam hitungan detik, atur rombongan belajar per wali kelas, dan siapkan draf rapor seluruh siswa satu kelas sekaligus.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Cara Kerja -->
        <section id="cara-kerja" class="section section-alt">
            <div class="container">
                <div class="section-head">
                    <span class="section-eyebrow">Cara Kerja</span>
                    <h2>Tiga Langkah Mudah Menuju Rapor Siap Bagikan</h2>
                    <p>Bunda guru tidak perlu mahir komputer — alurnya sesederhana mengisi pesan WhatsApp.</p>
                </div>
                <div class="steps">
                    <div class="step">
                        <div class="step-num">1</div>
                        <h3>Pilih Siswa &amp; Centang Indikator</h3>
                        <p>Pilih indikator yang tampak berkembang dan area yang perlu stimulasi untuk setiap elemen capaian.</p>
                    </div>
                    <div class="step">
                        <div class="step-num">2</div>
                        <h3>Rangkai Narasi &amp; Tambah Foto</h3>
                        <p>Paragraf otomatis tersusun. Tambahkan foto momen terbaik anak dan sesuaikan kalimat bila perlu.</p>
                    </div>
                    <div class="step">
                        <div class="step-num">3</div>
                        <h3>Unduh PDF &amp; Cetak</h3>
                        <p>Unduh rapor A4 rapi lengkap dengan kop sekolah dan kolom tanda tangan orang tua maupun kepala PAUD.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Demo Sandbox -->
        <section id="demo" class="section">
            <div class="container">
                <div class="section-head">
                    <span class="section-eyebrow">Uji Coba Tanpa Daftar</span>
                    <h2>Jelajahi Langsung Sesuai Peran Anda</h2>
                    <p>Masuk ke ruang demo berisi contoh data siswa agar Anda bisa merasakan kemudahannya sebelum mendaftar.</p>
                </div>
                <div class="grid-2">
                    <div class="demo-card is-kepala">
                        <span class="demo-tag">Peran Pengelola</span>
                        <h3>Demo Operator Sekolah</h3>
                        <p>Lihat gambaran menyeluruh pengelolaan lembaga, kelas, dan persetujuan rapor guru.</p>
                        <ul class="demo-list">
                            <li>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Kelola profil, kop lembaga &amp; tahun ajaran
                            </li>
                            <li>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Atur guru kelas, rombel &amp; impor siswa
                            </li>
                            <li>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Pantau progres &amp; tinjau hasil cetak rapor
                            </li>
                        </ul>
                        <a href="{{ route('demo.login', 'kepala') }}" class="btn btn-primary">Masuk Demo Operator Sekolah &rarr;</a>
                    </div>

                    <div class="demo-card is-guru">
                        <span class="demo-tag">Peran Pendidik</span>
                        <h3>Demo Guru Kelas</h3>
                        <p>Rasakan praktisnya menyusun narasi cerdas dan mendokumentasikan foto kegiatan siswa.</p>
                        <ul class="demo-list">
                            <li>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Centang indikator &amp; susun narasi otomatis
                            </li>
                            <li>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Unggah foto kegiatan anak per elemen
                            </li>
                            <li>
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                Unduh draf rapor siswa dalam format PDF A4
                            </li>
                        </ul>
                        <a href="{{ route('demo.login', 'guru') }}" class="btn btn-sky">Masuk Demo Guru Kelas &rarr;</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="section section-alt">
            <div class="container">
                <div class="section-head">
                    <span class="section-eyebrow">Pertanyaan Umum</span>
                    <h2>Yang Sering Ditanyakan Lembaga PAUD</h2>
                </div>
                <div class="faq-wrap">
                    <details class="faq-item">
                        <summary>Apakah narasi hasil asisten cerdas masih bisa diedit sendiri?</summary>
                        <p>Tentu bisa. Sistem membantu menyusun draf paragraf hangat dengan cepat, lalu guru tetap bebas mengubah atau menambahkan cerita khusus sesuai pengamatan harian anak.</p>
                    </details>
                    <details class="faq-item">
                        <summary>Apakah guru bisa mengisi rapor langsung lewat HP?</summary>
                        <p>Ya, RaporPAUD dapat dibuka melalui browser HP maupun laptop tanpa perlu mengunduh aplikasi tambahan, sehingga foto kegiatan dari kamera HP bisa langsung diunggah.</p>
                    </details>
                    <details class="faq-item">
                        <summary>Apakah format rapornya sudah sesuai Kurikulum Merdeka?</summary>
                        <p>Ya, struktur laporan disusun mengikuti 3 elemen Capaian Pembelajaran Fase Fondasi (Nilai Agama &amp; Budi Pekerti, Jati Diri, serta Dasar-dasar Literasi, Matematika, Sains, Teknologi, Rekayasa &amp; Seni).</p>
                    </details>
                    <details class="faq-item">
                        <summary>Bagaimana cara mulai menggunakan RaporPAUD?</summary>
                        <p>Buat akun Member gratis, verifikasi satu kanal kontak, lalu daftarkan sekolah dengan NPSN yang sesuai. Pembuatan akun tidak otomatis mengaktifkan trial, langganan, atau akses produk; aktivasi sekolah dilakukan terpisah.</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- CTA Penutup -->
        <section class="section" style="padding-bottom: 0;">
            <div class="container">
                <div class="cta-banner">
                    <h2>Siap Menghemat Waktu Penyusunan Rapor Semester Ini?</h2>
                    <p>Buat akun Member gratis untuk mendaftarkan sekolah dan mengelola layanan yang tersedia.</p>
                    <div class="cta-actions">
                        <a href="{{ route('member.register') }}" class="btn btn-white">Buat Akun Member &rarr;</a>
                        <a href="{{ route('member.login') }}" class="btn btn-ghost-white">Masuk Member</a>
                        <a href="{{ url('/app/login') }}" class="btn btn-ghost-white">Login Operator / Guru</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-wrap">
            <p>&copy; {{ date('Y') }} Rapor Digital PAUD. Seluruh hak cipta dilindungi.</p>
            <div class="footer-links">
                <a href="#fitur">Fitur</a>
                <a href="#demo">Demo</a>
                <a href="{{ url('/app') }}">Portal Sekolah</a>
                {{-- Disarankan menyembunyikan tautan admin pusat dari halaman publik --}}
                <a href="{{ url('/admin') }}">Pengelola Pusat</a>
            </div>
        </div>
    </footer>

    <!-- Bottom Navigation Bar (Khusus Mobile / Layar Kecil <= 900px) -->
    <!-- <nav class="bottom-nav" aria-label="Navigasi bawah mobile">
        <a href="#beranda" class="bottom-nav-item is-active">
            <div class="bottom-nav-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
            </div>
            <span>Beranda</span>
        </a>
        <a href="#fitur" class="bottom-nav-item">
            <div class="bottom-nav-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/>
                </svg>
            </div>
            <span>Fitur</span>
        </a>
        <a href="#cara-kerja" class="bottom-nav-item">
            <div class="bottom-nav-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="10" y1="6" x2="21" y2="6"/>
                    <line x1="10" y1="12" x2="21" y2="12"/>
                    <line x1="10" y1="18" x2="21" y2="18"/>
                    <path d="M4 6h1v4"/>
                    <path d="M4 10h2"/>
                    <path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>
                </svg>
            </div>
            <span>Alur</span>
        </a>
        <a href="#demo" class="bottom-nav-item">
            <div class="bottom-nav-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <polygon points="10 8 16 12 10 16 10 8"/>
                </svg>
            </div>
            <span>Demo</span>
        </a>
        <a href="#faq" class="bottom-nav-item">
            <div class="bottom-nav-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </div>
            <span>FAQ</span>
        </a>
    </nav> -->

    <script>
        /* Mini-Simulator Narasi Rapor */
        (function () {
            const nameInput = document.getElementById('sim-name');
            const options = document.querySelectorAll('.sim-opt');
            const output = document.getElementById('sim-result');

            function joinNatural(items) {
                if (items.length === 0) return '';
                if (items.length === 1) return items[0];
                if (items.length === 2) return items[0] + ' dan ' + items[1];
                return items.slice(0, -1).join(', ') + ', serta ' + items[items.length - 1];
            }

            function renderNarrative() {
                const rawName = (nameInput.value || '').trim();
                const name = rawName !== '' ? rawName : 'Ananda';
                const goods = [];
                const stims = [];

                options.forEach(function (opt) {
                    if (!opt.checked) return;
                    if (opt.dataset.type === 'good') goods.push(opt.dataset.text);
                    if (opt.dataset.type === 'stim') stims.push(opt.dataset.text);
                });

                let text = '';
                if (goods.length > 0) {
                    text += 'Alhamdulillah, pada semester ini ' + name + ' menunjukkan perkembangan yang menggembirakan. ' + name + ' ' + joinNatural(goods) + '.';
                }
                if (stims.length > 0) {
                    if (text !== '') text += ' ';
                    text += 'Di rumah, Ayah dan Bunda dapat mendampingi ' + name + ' untuk ' + joinNatural(stims) + ' agar semakin percaya diri.';
                }
                if (text === '') {
                    text = 'Silakan centang minimal satu indikator di atas untuk melihat contoh narasi otomatis bagi ' + name + '.';
                }

                output.textContent = text;
            }

            nameInput.addEventListener('input', renderNarrative);
            options.forEach(function (opt) {
                opt.addEventListener('change', renderNarrative);
            });

            renderNarrative();
        })();

        /* Indikator Aktif Otomatis pada Bottom Nav (Scroll-Spy) */
        (function () {
            const navItems = document.querySelectorAll('.bottom-nav-item');
            const sectionIds = ['beranda', 'fitur', 'cara-kerja', 'demo', 'faq'];
            const sections = sectionIds.map(function (id) {
                return { id: id, el: document.getElementById(id) };
            }).filter(function (s) { return s.el !== null; });

            function setActiveNav(activeId) {
                navItems.forEach(function (item) {
                    const isActive = item.getAttribute('href') === '#' + activeId;
                    item.classList.toggle('is-active', isActive);
                    if (isActive) {
                        item.setAttribute('aria-current', 'location');
                    } else {
                        item.removeAttribute('aria-current');
                    }
                });
            }

            function updateActiveOnScroll() {
                const scrollY = window.scrollY;
                if (scrollY <= 60) {
                    setActiveNav('beranda');
                    return;
                }
                if (scrollY + window.innerHeight >= document.documentElement.scrollHeight - 40) {
                    setActiveNav('faq');
                    return;
                }

                let current = 'beranda';
                sections.forEach(function (sec) {
                    if (sec.el.getBoundingClientRect().top <= 160) {
                        current = sec.id;
                    }
                });
                setActiveNav(current);
            }

            window.addEventListener('scroll', updateActiveOnScroll, { passive: true });
            navItems.forEach(function (item) {
                item.addEventListener('click', function () {
                    setActiveNav(this.getAttribute('href').slice(1));
                });
            });
            updateActiveOnScroll();
        })();

    </script>
</body>
</html>