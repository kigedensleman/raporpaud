<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sekolah Saya · SmartRapor</title>
    <style>
        :root { color-scheme: light; --ink:#172033; --muted:#64748b; --line:#dbe3ee; --green:#047857; --pale:#ecfdf5; --bg:#f5f8fc; }
        * { box-sizing:border-box; }
        body { margin:0; background:var(--bg); color:var(--ink); font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif; }
        main { width:min(760px,100%); margin:0 auto; padding:24px 16px 56px; }
        header { display:flex; align-items:flex-start; justify-content:space-between; gap:14px; margin:8px 0 22px; }
        .header-link { flex-shrink:0; margin-top:8px; padding:8px 11px; border:1px solid var(--line); border-radius:10px; background:#fff; color:var(--ink); font-size:13px; font-weight:700; text-decoration:none; }
        .header-link:hover { border-color:var(--green); color:var(--green); }
        .logout-form { display:inline; }
        @media(max-width:420px) { header { display:block; } .header-link { display:inline-block; margin:8px 6px 0 0; } }
        .eyebrow { color:var(--green); font-size:12px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        h1 { margin:5px 0 4px; font-size:clamp(26px,7vw,36px); line-height:1.15; }
        h2 { margin:0 0 6px; font-size:20px; }
        p { margin:6px 0 14px; }
        .muted { color:var(--muted); font-size:14px; }
        .card { margin:14px 0; padding:20px; border:1px solid var(--line); border-radius:18px; background:#fff; box-shadow:0 8px 24px rgba(15,23,42,.04); }
        label { display:block; margin:14px 0 6px; font-size:14px; font-weight:700; }
        input, select { display:block; width:100%; min-height:48px; padding:11px 12px; border:1px solid #cbd5e1; border-radius:11px; background:#fff; color:var(--ink); font:inherit; }
        input:focus, select:focus { outline:3px solid rgba(16,185,129,.2); border-color:var(--green); }
        input[type=radio] { width:18px; min-height:18px; margin:0 9px 0 0; accent-color:var(--green); }
        .choice { display:flex; align-items:center; gap:4px; margin:10px 0; font-weight:600; }
        button { width:100%; min-height:48px; margin-top:16px; padding:11px 16px; border:0; border-radius:12px; background:var(--green); color:#fff; font:inherit; font-weight:800; cursor:pointer; }
        button:hover { background:#065f46; }
        .alert { padding:12px 14px; border-radius:12px; margin:12px 0; }
        .success { background:var(--pale); color:#065f46; border:1px solid #a7f3d0; }
        .error { background:#fff1f2; color:#9f1239; border:1px solid #fecdd3; }
        .school { padding:13px 0; border-top:1px solid var(--line); }
        .school:first-of-type { border-top:0; }
        .pill { display:inline-block; padding:3px 9px; border-radius:999px; background:#f1f5f9; color:#475569; font-size:12px; font-weight:700; }
        .pill.pending { background:#fff7ed; color:#9a3412; }
        .pill.active { background:var(--pale); color:#065f46; }
        .help { margin-top:5px; color:var(--muted); font-size:13px; }
        .errors { margin:5px 0 0; color:#be123c; font-size:13px; }
        @media (max-width:480px) { main { padding:18px 12px 40px; } .card { padding:16px; border-radius:15px; } }
    </style>
</head>
<body>
<main>
    <header>
        <div>
            <div class="eyebrow">Area Member</div>
            <h1>Sekolah Saya</h1>
            <p class="muted">Kelola sekolah yang terhubung dengan akun Member Anda.</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end">
            @if ($member->member_verified_at)
                <a href="{{ route('member.services.index') }}" class="header-link">Layanan</a>
            @endif
            @if ($schools->contains(fn ($school) => $school->is_active))
                <a href="{{ url('/app/login') }}" class="header-link">Aplikasi Sekolah</a>
            @endif
            <form method="post" action="{{ route('member.logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="header-link">Keluar</button>
            </form>
        </div>
    </header>

    @if (session('status'))
        <div class="alert success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error" role="alert">
            <strong>Periksa kembali:</strong>
            <ul style="margin:6px 0 0;padding-left:20px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $member->member_verified_at)
        <section class="card" aria-labelledby="verify-heading">
            <h2 id="verify-heading">Verifikasi kontak Member</h2>
            <p class="muted">Pilih email akun atau WhatsApp. Kode berlaku 5 menit, sekali pakai, dan kontak kedua dapat diverifikasi belakangan.</p>

            @if ($pendingChallenge)
                <div class="alert success">Kode terbaru dikirim melalui {{ $pendingChallenge->channel === 'email' ? 'email akun' : 'WhatsApp' }}. Masukkan kode untuk melanjutkan.</div>
                <form method="post" action="{{ route('member.verification.confirm') }}">
                    @csrf
                    <label for="code">Kode verifikasi 6 digit</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                    @error('code') <div class="errors">{{ $message }}</div> @enderror
                    <button type="submit">Verifikasi kontak</button>
                </form>
            @endif

            <form method="post" action="{{ route('member.verification.request') }}" id="member-otp-request">
                @csrf
                <fieldset style="border:0;padding:0;margin:0">
                    <legend style="font-weight:700;font-size:14px">Kanal OTP</legend>
                    <label class="choice"><input type="radio" name="channel" value="email" @checked(old('channel', $member->member_verification_channel ?? 'email') === 'email')> Email akun</label>
                    <label class="choice"><input type="radio" name="channel" value="whatsapp" @checked(old('channel', $member->member_verification_channel ?? 'email') === 'whatsapp')> WhatsApp</label>
                </fieldset>
                <div id="whatsapp-field">
                    <label for="whatsapp_phone">Nomor WhatsApp</label>
                    <input id="whatsapp_phone" name="whatsapp_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="32" value="{{ old('whatsapp_phone', $member->whatsapp_phone) }}">
                    <div class="help">Format Indonesia, misalnya 0812… atau 62812…</div>
                    @error('whatsapp_phone') <div class="errors">{{ $message }}</div> @enderror
                </div>
                <button type="submit">{{ $pendingChallenge ? 'Kirim ulang / ganti kanal' : 'Kirim kode verifikasi' }}</button>
            </form>
        </section>
    @else
        <section class="card" aria-labelledby="school-heading">
            <h2 id="school-heading">Daftarkan sekolah</h2>
            <p class="muted">NPSN wajib diisi. Slug dibuat sebagai pratinjau dari nama sekolah dan dapat Anda ubah.</p>
            <form method="post" action="{{ route('member.schools.store') }}" id="member-school-form">
                @csrf
                <label for="school-name">Nama sekolah</label>
                <input id="school-name" name="name" type="text" maxlength="255" value="{{ old('name') }}" required>
                @error('name') <div class="errors">{{ $message }}</div> @enderror

                <label for="school-slug">Slug sekolah</label>
                <input id="school-slug" name="slug" type="text" maxlength="63" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="{{ old('slug') }}" autocomplete="off" required>
                <div class="help">Dipakai untuk alamat tenant nanti. Nama seperti www, admin, member, dan api dicadangkan.</div>
                @error('slug') <div class="errors">{{ $message }}</div> @enderror

                <label for="school-npsn">NPSN</label>
                <input id="school-npsn" name="npsn" type="text" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" autocomplete="off" value="{{ old('npsn') }}" required>
                @error('npsn') <div class="errors">{{ $message }}</div> @enderror

                <label for="institution-type">Jenis lembaga</label>
                <select id="institution-type" name="institution_type" required>
                    <option value="paud" @selected(old('institution_type', 'paud') === 'paud')>PAUD / TK / KB</option>
                    <option value="pesantren" @selected(old('institution_type') === 'pesantren')>Pondok Pesantren</option>
                    <option value="school" @selected(old('institution_type') === 'school')>Sekolah / Madrasah</option>
                    <option value="campus" @selected(old('institution_type') === 'campus')>Kampus / Akademi</option>
                </select>
                @error('institution_type') <div class="errors">{{ $message }}</div> @enderror

                <button type="submit">Daftarkan sekolah</button>
            </form>
            <p class="help">Sekolah baru dibuat nonaktif. Belum ada trial, langganan, atau akses produk sampai tahap aktivasi yang disetujui.</p>
        </section>
    @endif

    <section class="card" aria-labelledby="schools-list-heading">
        <h2 id="schools-list-heading">Sekolah terhubung</h2>
        @forelse ($schools as $school)
            <div class="school">
                <strong>{{ $school->name }}</strong>
                <div class="muted">NPSN {{ $school->npsn ?: '—' }} · {{ $school->slug }}</div>
                <span class="pill {{ $school->is_active ? 'active' : 'pending' }}">{{ $school->is_active ? 'Aktif' : 'Menunggu aktivasi' }}</span>
            </div>
        @empty
            <p class="muted">Belum ada sekolah yang terhubung ke akun Member ini.</p>
        @endforelse
    </section>
</main>

<script>
(() => {
    const requestForm = document.getElementById('member-otp-request');
    if (requestForm) {
        const phoneField = document.getElementById('whatsapp-field');
        const phoneInput = document.getElementById('whatsapp_phone');
        const updateChannelFields = () => {
            const selected = requestForm.querySelector('input[name="channel"]:checked')?.value;
            const useWhatsApp = selected === 'whatsapp';
            phoneField.hidden = !useWhatsApp;
            phoneInput.disabled = !useWhatsApp;
            phoneInput.required = useWhatsApp;
        };
        requestForm.querySelectorAll('input[name="channel"]').forEach((radio) => radio.addEventListener('change', updateChannelFields));
        updateChannelFields();
    }

    const nameInput = document.getElementById('school-name');
    const slugInput = document.getElementById('school-slug');
    if (nameInput && slugInput) {
        let slugEdited = Boolean(slugInput.value);
        slugInput.addEventListener('input', () => { slugEdited = true; });
        nameInput.addEventListener('input', () => {
            if (slugEdited) return;
            slugInput.value = nameInput.value
                .toLowerCase()
                .normalize('NFKD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '')
                .slice(0, 63);
        });
    }
})();
</script>
</body>
</html>
