@php
    $isDashboard = request()->routeIs('filament.*.pages.dashboard');
    $tenantName = null;
    try {
        $tenantName = \Filament\Facades\Filament::getTenant()?->name;
    } catch (\Throwable $e) {}
@endphp

<style>
    /* ===================================================================== */
    /* TEMA VISUAL CERAH & HANGAT PAUD (LIGHT & DARK MODE)                   */
    /* ===================================================================== */

    /* 1. Latar Belakang Halaman Utama (Tidak Polos) */
    body.fi-body {
        background: linear-gradient(145deg, #ecfdf5 0%, #f8fafc 45%, #fefce8 100%) !important;
        background-attachment: fixed !important;
    }

    html.dark body.fi-body {
        background: linear-gradient(145deg, #071312 0%, #0b1120 50%, #111827 100%) !important;
        background-attachment: fixed !important;
    }

    /* 2. Topbar & Sidebar Efek Kaca Lembut */
    .fi-topbar {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(12px) !important;
        border-bottom: 1px solid rgba(16, 185, 129, 0.15) !important;
    }

    html.dark .fi-topbar {
        background: rgba(15, 23, 42, 0.85) !important;
        border-bottom: 1px solid rgba(52, 211, 153, 0.15) !important;
    }

    .fi-sidebar {
        background: rgba(255, 255, 255, 0.92) !important;
        backdrop-filter: blur(10px) !important;
        border-right: 1px solid rgba(16, 185, 129, 0.15) !important;
    }

    html.dark .fi-sidebar {
        background: rgba(15, 23, 42, 0.92) !important;
        border-right: 1px solid rgba(52, 211, 153, 0.12) !important;
    }

    /* Item Menu Sidebar Aktif Lebih Hidup */
    .fi-sidebar-item-active a {
        background: linear-gradient(90deg, #d1fae5 0%, #ecfdf5 100%) !important;
        border-left: 4px solid #059669 !important;
        color: #065f46 !important;
        font-weight: 700 !important;
    }

    html.dark .fi-sidebar-item-active a {
        background: linear-gradient(90deg, rgba(16, 185, 129, 0.22) 0%, rgba(16, 185, 129, 0.05) 100%) !important;
        border-left: 4px solid #34d399 !important;
        color: #6ee7b7 !important;
    }

    /* 3. Kartu Statistik Dasbor Berwarna (Color-Coded Stats) */
    .fi-wi-stats-overview-stat {
        border-radius: 18px !important;
        border: 1px solid rgba(255, 255, 255, 0.8) !important;
        box-shadow: 0 8px 20px -6px rgba(15, 23, 42, 0.07) !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease !important;
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px -6px rgba(15, 23, 42, 0.12) !important;
    }

    /* Warna Khusus Tiap Kartu Statistik (Light Mode) */
    .fi-wi-stats-overview-stat:nth-child(1) {
        background: linear-gradient(135deg, #ffffff 0%, #d1fae5 100%) !important;
        border-left: 5px solid #059669 !important;
    }
    .fi-wi-stats-overview-stat:nth-child(2) {
        background: linear-gradient(135deg, #ffffff 0%, #fef3c7 100%) !important;
        border-left: 5px solid #d97706 !important;
    }
    .fi-wi-stats-overview-stat:nth-child(3) {
        background: linear-gradient(135deg, #ffffff 0%, #e0f2fe 100%) !important;
        border-left: 5px solid #0284c7 !important;
    }

    /* Warna Khusus Tiap Kartu Statistik (Dark Mode) */
    html.dark .fi-wi-stats-overview-stat:nth-child(1) {
        background: linear-gradient(135deg, #132a24 0%, #0f172a 100%) !important;
        border: 1px solid rgba(52, 211, 153, 0.25) !important;
        border-left: 5px solid #10b981 !important;
    }
    html.dark .fi-wi-stats-overview-stat:nth-child(2) {
        background: linear-gradient(135deg, #2b2113 0%, #0f172a 100%) !important;
        border: 1px solid rgba(251, 191, 36, 0.25) !important;
        border-left: 5px solid #f59e0b !important;
    }
    html.dark .fi-wi-stats-overview-stat:nth-child(3) {
        background: linear-gradient(135deg, #122536 0%, #0f172a 100%) !important;
        border: 1px solid rgba(56, 189, 248, 0.25) !important;
        border-left: 5px solid #0ea5e9 !important;
    }

    /* 4. Kartu Konten, Section Formulir & Wadah Tabel Lebih Lembut */
    .fi-section,
    .fi-ta-ctn,
    .fi-wi-account {
        border-radius: 18px !important;
        box-shadow: 0 6px 18px -4px rgba(15, 23, 42, 0.05) !important;
        border: 1px solid rgba(226, 232, 240, 0.85) !important;
    }

    html.dark .fi-section,
    html.dark .fi-ta-ctn,
    html.dark .fi-wi-account {
        background-color: rgba(30, 41, 59, 0.75) !important;
        border: 1px solid rgba(51, 65, 85, 0.7) !important;
    }

    /* Header Tabel Bernuansa Hijau Lembut */
    .fi-ta-header-cell {
        background-color: #f0fdf4 !important;
    }
    html.dark .fi-ta-header-cell {
        background-color: rgba(6, 78, 59, 0.25) !important;
    }

    /* Banner Sambutan Dasbor */
    .paud-welcome-banner {
        background: linear-gradient(120deg, #059669 0%, #0d9488 60%, #0284c7 100%);
        color: #ffffff;
        border-radius: 20px;
        padding: 22px 24px;
        margin-bottom: 20px;
        box-shadow: 0 12px 28px -8px rgba(5, 150, 105, 0.45);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }
    .paud-welcome-banner h2 {
        font-size: 19px;
        font-weight: 800;
        margin: 0 0 4px 0;
        color: #ffffff;
    }
    .paud-welcome-banner p {
        font-size: 13.5px;
        margin: 0;
        color: rgba(255, 255, 255, 0.9);
    }
    .paud-banner-cta {
        background: #ffffff;
        color: #065f46;
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
        white-space: nowrap;
    }
</style>


@if(! $isDashboard)
<style>
    /* Sembunyikan kotak pencarian global saat berada di halaman tabel / formulir */
    .fi-global-search-field {
        display: none !important;
    }
</style>
@endif

<style>
    .paud-mobile-fab-wrap {
        position: fixed;
        bottom: 22px;
        right: 20px;
        z-index: 99999;
        display: flex;
        flex-direction: column-reverse;
        align-items: flex-end;
        gap: 12px;
    }

    /* Sembunyikan FAB di layar desktop (> 900px) */
    @media (min-width: 901px) {
        .paud-mobile-fab-wrap,
        .paud-fab-backdrop {
            display: none !important;
        }
    }

    /* Sembunyikan tombol menu kiri atas bawaan Filament di layar HP/Tablet (<= 900px) */
   @media (max-width: 900px) {
    .fi-topbar {
        height: auto !important;
        min-height: 58px !important;
        padding-top: 6px !important;
        padding-bottom: 6px !important;
    }

    .paud-mobile-topbar-title {
        display: -webkit-box !important;
        -webkit-line-clamp: 2 !important;
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
        white-space: normal !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        line-height: 1.25 !important;
        color: #065f46 !important;
        max-width: calc(100vw - 115px) !important;
        padding-right: 8px !important;
    }

    .dark .paud-mobile-topbar-title {
        color: #34d399 !important;
    }
}
    .paud-fab-main-btn {
        width: 58px;
        height: 58px;
        border-radius: 9999px;
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
        color: #ffffff;
        border: 2px solid rgba(255, 255, 255, 0.25);
        box-shadow: 0 10px 25px -5px rgba(5, 150, 105, 0.6), 0 4px 10px -2px rgba(0, 0, 0, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .paud-fab-main-btn:active { transform: scale(0.92); }
    .paud-fab-menu-list {
        display: flex;
        flex-direction: column-reverse;
        align-items: flex-end;
        gap: 10px;
        margin-bottom: 4px;
    }
    .paud-fab-item {
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(255, 255, 255, 0.97);
        backdrop-filter: blur(8px);
        color: #0f172a;
        padding: 8px 10px 8px 16px;
        border-radius: 9999px;
        font-size: 13.5px;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.14);
        border: 1px solid #e2e8f0;
        font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .dark .paud-fab-item {
        background: rgba(30, 41, 59, 0.96);
        color: #f8fafc;
        border-color: #334155;
    }
    .paud-fab-badge {
        width: 34px;
        height: 34px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .paud-fab-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.35);
        backdrop-filter: blur(2px);
        z-index: 99998;
    }

  /* ===== TRANSFORMASI TABEL KE KARTU (CARD VIEW) KHUSUS LAYAR HP ===== */
@media (max-width: 767px) {
    .fi-topbar {
        padding-left: 12px !important;
        padding-right: 12px !important;
        height: 58px !important;
    }

    .fi-ta-content {
        overflow-x: visible !important;
        padding: 8px !important;
        background: transparent !important;
    }

    /* Sembunyikan header tabel atas di HP */
    .fi-ta-table thead {
        display: none !important;
    }

    .fi-ta-table,
    .fi-ta-table tbody {
        display: block !important;
        width: 100% !important;
    }

    /* Ubah setiap baris menjadi Kartu (Card) */
    .fi-ta-table tbody tr {
        display: flex !important;
        flex-direction: column !important;
        background-color: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 16px !important;
        padding: 14px 16px !important;
        margin-bottom: 12px !important;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05) !important;
        position: relative !important;
    }

    .dark .fi-ta-table tbody tr {
        background-color: #1e293b !important;
        border-color: #334155 !important;
    }

    /* Setiap sel data tampil rapi di dalam kartu */
    .fi-ta-table tbody td {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        padding: 4px 0 !important;
        border: none !important;
        width: 100% !important;
        text-align: left !important;
        color: #1e293b !important;
    }

    .dark .fi-ta-table tbody td {
        color: #f1f5f9 !important;
    }

    /* Jika sel pertama adalah checkbox pilih massal, taruh rapi di pojok kanan atas kartu */
    .fi-ta-table tbody td.fi-ta-selection-cell {
        position: absolute !important;
        top: 14px !important;
        right: 14px !important;
        width: auto !important;
        padding: 0 !important;
    }

 /* Sembunyikan judul mobile ini di layar laptop/desktop */
.paud-mobile-topbar-title {
    display: none;
}

@media (max-width: 900px) {
    .paud-mobile-topbar-title {
        display: block !important;
        font-size: 15px !important;
        font-weight: 700 !important;
        color: #065f46 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        max-width: 190px !important;
    }

    .dark .paud-mobile-topbar-title {
        color: #34d399 !important;
    }
}

    /* Judul Kartu (Kolom teks pertama, baik td:first-child non-checkbox maupun td setelah checkbox) */
    .fi-ta-table tbody td:not(.fi-ta-selection-cell):first-of-type,
    .fi-ta-table tbody td.fi-ta-selection-cell + td {
        font-size: 15.5px !important;
        font-weight: 700 !important;
        color: #065f46 !important;
        padding-right: 32px !important;
        padding-bottom: 8px !important;
        margin-bottom: 6px !important;
        border-bottom: 1px dashed #e2e8f0 !important;
    }

    .dark .fi-ta-table tbody td:not(.fi-ta-selection-cell):first-of-type,
    .dark .fi-ta-table tbody td.fi-ta-selection-cell + td {
        color: #34d399 !important;
        border-bottom-color: #334155 !important;
    }

    /* Pastikan teks di dalam kolom tabel Filament terlihat kontras */
    .fi-ta-text-item-label {
        color: inherit !important;
        font-size: inherit !important;
        font-weight: inherit !important;
    }

    /* Kolom terakhir (Tombol Edit / Cetak PDF / Hapus) berjejer di bawah kartu */
    .fi-ta-table tbody td:last-child {
        margin-top: 10px !important;
        padding-top: 10px !important;
        border-top: 1px solid #f1f5f9 !important;
        justify-content: flex-end !important;
        gap: 8px !important;
    }

        /* Tampilkan nama header kolom tabel di sisi kiri setiap baris kartu */
    .fi-ta-table tbody td[data-label]:not(.fi-ta-selection-cell):not(:last-child)::before {
        content: attr(data-label);
        font-size: 12px !important;
        font-weight: 600 !important;
        color: #64748b !important;
        margin-right: 12px !important;
        flex-shrink: 0 !important;
    }

    .dark .fi-ta-table tbody td[data-label]:not(.fi-ta-selection-cell):not(:last-child)::before {
        color: #94a3b8 !important;
    }


    .dark .fi-ta-table tbody td:last-child {
        border-top-color: #334155 !important;
    }

    .fi-btn {
        min-height: 40px !important;
        border-radius: 10px !important;
    }

    .fi-main {
        padding-bottom: 95px !important;
    }
}

/* Form ceklis ATP: kelompok TP mudah dibaca dan opsi nyaman disentuh di HP. */
@media (max-width: 640px) {
    .paud-atp-goal-card .fi-section-header {
        align-items: flex-start !important;
    }

    .paud-atp-goal-card .fi-section-heading,
    .paud-atp-goal-card .fi-section-description {
        line-height: 1.45 !important;
        overflow-wrap: anywhere !important;
    }

    .paud-atp-indicator .fi-fo-radio {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 0.25rem 0.9rem !important;
    }

    .paud-atp-indicator .fi-fo-radio label {
        min-height: 44px !important;
        align-items: center !important;
        display: inline-flex !important;
    }
}

</style>

@php
    $panelId = null;
    try { $panelId = \Filament\Facades\Filament::getCurrentPanel()?->getId(); } catch (\Throwable $e) {}
    $tenant = null;
    try { $tenant = \Filament\Facades\Filament::getTenant(); } catch (\Throwable $e) {}
@endphp

<div>
    {{-- Backdrop redup saat menu terbuka --}}
    <div id="paud-fab-backdrop" onclick="togglePaudFab(false)" style="display: none;" class="paud-fab-backdrop"></div>

    <div class="paud-mobile-fab-wrap">
        {{-- Tombol Bulat Utama (+) --}}
        <button type="button" onclick="togglePaudFab()" aria-label="Menu Navigasi" class="paud-fab-main-btn">
            <svg id="paud-fab-plus-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition: transform 0.25s ease;">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
        </button>

        {{-- Daftar Menu Melayang --}}
        <div id="paud-fab-menu" style="display: none;" class="paud-fab-menu-list">
            @if($panelId === 'app' && $tenant)
                <a href="{{ \Filament\Pages\Dashboard::getUrl() }}" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Dashboard</span>
                    <span class="paud-fab-badge" style="background: #ecfdf5; color: #059669;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </span>
                </a>
                <a href="{{ \App\Filament\App\Resources\Paud\PaudReports\PaudReportResource::getUrl('index') }}" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Data Rapor PAUD</span>
                    <span class="paud-fab-badge" style="background: #eff6ff; color: #2563eb;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </span>
                </a>
                <a href="{{ \App\Filament\App\Resources\Paud\PaudReports\PaudReportResource::getUrl('create') }}" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>+ Buat Rapor Baru</span>
                    <span class="paud-fab-badge" style="background: #fef3c7; color: #d97706;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </span>
                </a>
                <a href="{{ \App\Filament\App\Resources\Academic\Students\StudentResource::getUrl('index') }}" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Peserta Didik</span>
                    <span class="paud-fab-badge" style="background: #f3e8ff; color: #7c3aed;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </span>
                </a>
                @if(auth()->user()?->role === 'tenant_admin')
                    <a href="{{ \App\Filament\App\Resources\Teachers\TeacherResource::getUrl('index') }}" onclick="togglePaudFab(false)" class="paud-fab-item">
                        <span>Data Guru</span>
                        <span class="paud-fab-badge" style="background: #fce7f3; color: #db2777;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                        </span>
                    </a>
                @endif

            @elseif($panelId === 'admin')
                <a href="/admin" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Dashboard Pusat</span>
                    <span class="paud-fab-badge" style="background: #ecfdf5; color: #059669;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    </span>
                </a>
                <a href="{{ url('/') }}" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Halaman Depan</span>
                    <span class="paud-fab-badge" style="background: #eff6ff; color: #2563eb;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>
                    </span>
                </a>

            @else
                {{-- MENU HALAMAN DEPAN (welcome.blade.php) --}}
                <a href="#beranda" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Beranda</span>
                    <span class="paud-fab-badge" style="background: #ecfdf5; color: #059669;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    </span>
                </a>
                <a href="#fitur" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Fitur Unggulan</span>
                    <span class="paud-fab-badge" style="background: #fef3c7; color: #d97706;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                    </span>
                </a>
                <a href="#cara-kerja" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Cara Kerja</span>
                    <span class="paud-fab-badge" style="background: #f3e8ff; color: #7c3aed;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/></svg>
                    </span>
                </a>
                <a href="#demo" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>Coba Demo</span>
                    <span class="paud-fab-badge" style="background: #e0f2fe; color: #0284c7;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    </span>
                </a>
                <a href="#faq" onclick="togglePaudFab(false)" class="paud-fab-item">
                    <span>FAQ</span>
                    <span class="paud-fab-badge" style="background: #f1f5f9; color: #475569;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                </a>
                <a href="{{ url('/app') }}" onclick="togglePaudFab(false)" class="paud-fab-item" style="background: #059669; color: #ffffff; border-color: #059669;">
                    <span>Login Sekolah &rarr;</span>
                    <span class="paud-fab-badge" style="background: rgba(255,255,255,0.2); color: #ffffff;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    </span>
                </a>
            @endif
        </div>
    </div>
</div>

<script>
    window.paudFabOpen = false;
    function togglePaudFab(forceState) {
        window.paudFabOpen = (typeof forceState === 'boolean') ? forceState : !window.paudFabOpen;
        var menu = document.getElementById('paud-fab-menu');
        var backdrop = document.getElementById('paud-fab-backdrop');
        var icon = document.getElementById('paud-fab-plus-icon');
        if (menu) menu.style.display = window.paudFabOpen ? 'flex' : 'none';
        if (backdrop) backdrop.style.display = window.paudFabOpen ? 'block' : 'none';
        if (icon) icon.style.transform = window.paudFabOpen ? 'rotate(45deg)' : 'rotate(0deg)';
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && window.paudFabOpen) togglePaudFab(false);
    });

        function applyMobileTableLabels() {
        document.querySelectorAll('.fi-ta-table').forEach(function (table) {
            var headers = [];
            table.querySelectorAll('thead th').forEach(function (th) {
                headers.push(th.innerText.trim());
            });

            table.querySelectorAll('tbody tr').forEach(function (tr) {
                tr.querySelectorAll('td').forEach(function (td, index) {
                    if (headers[index] && headers[index] !== '') {
                        td.setAttribute('data-label', headers[index]);
                    }
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', applyMobileTableLabels);
    document.addEventListener('livewire:navigated', applyMobileTableLabels);
    setInterval(applyMobileTableLabels, 1000);

</script>
