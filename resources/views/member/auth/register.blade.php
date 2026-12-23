<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Akun Member · RaporPAUD</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f8fc;color:#172033;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}.wrap{width:min(560px,100%);margin:0 auto;padding:28px 16px 48px}.brand{display:flex;align-items:center;gap:10px;margin:4px 0 22px;text-decoration:none;color:#172033;font-weight:800}.mark{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#059669,#34d399);color:#fff}.card{padding:24px;border:1px solid #dbe3ee;border-radius:18px;background:#fff;box-shadow:0 10px 26px rgba(15,23,42,.05)}h1{margin:0 0 6px;font-size:29px;line-height:1.2}p{margin:7px 0 16px;color:#64748b}.notice{margin:14px 0;padding:12px;border-radius:11px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}label{display:block;margin:14px 0 6px;font-weight:700;font-size:14px}input{width:100%;min-height:48px;padding:11px 12px;border:1px solid #cbd5e1;border-radius:11px;background:#fff;font:inherit;color:#172033}input:focus{outline:3px solid rgba(16,185,129,.18);border-color:#059669}.choice{display:flex;align-items:center;gap:8px;margin:10px 0;font-weight:600}.choice input{width:18px;min-height:18px;margin:0;accent-color:#059669}.help{margin-top:5px;font-size:13px;color:#64748b}.error-box{margin:14px 0;padding:12px;border-radius:11px;background:#fff1f2;color:#9f1239;border:1px solid #fecdd3}.field-error{margin-top:4px;color:#be123c;font-size:13px}button{width:100%;min-height:49px;margin-top:18px;padding:12px 16px;border:0;border-radius:12px;background:#059669;color:white;font:inherit;font-weight:800;cursor:pointer}button:hover{background:#047857}.bottom{margin:17px 0 0;text-align:center;font-size:14px}.bottom a{color:#047857;font-weight:700}.fine{margin-top:16px;font-size:12px;color:#64748b}@media(max-width:480px){.wrap{padding:18px 12px 36px}.card{padding:18px}}
    </style>
</head>
<body>
<div class="wrap">
    <a class="brand" href="{{ route('home') }}"><span class="mark">R</span><span>RaporPAUD <small style="display:block;font-size:11px;color:#64748b;font-weight:600">Area Member</small></span></a>
    <main class="card">
        <h1>Buat akun Member</h1>
        <p>Pendaftaran akun gratis. Verifikasi satu kanal kontak untuk mulai mendaftarkan sekolah.</p>
        @if ($errors->any())
            <div class="error-box" role="alert"><strong>Periksa kembali data berikut:</strong><ul style="margin:6px 0 0;padding-left:20px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="post" action="{{ route('member.register.store') }}" id="member-register-form">
            @csrf
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" maxlength="255" autocomplete="name" value="{{ old('name') }}" required>
            @error('name')<div class="field-error">{{ $message }}</div>@enderror

            <label for="email">Email untuk masuk</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="email" value="{{ old('email') }}" required>
            <div class="help">Email menjadi nama pengguna. Jika memilih WhatsApp untuk OTP, email ini belum otomatis terverifikasi.</div>
            @error('email')<div class="field-error">{{ $message }}</div>@enderror

            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
            <div class="help">Minimal 12 karakter. Buat kata sandi unik dan jangan kirimkan kepada siapa pun.</div>
            @error('password')<div class="field-error">{{ $message }}</div>@enderror

            <label for="password_confirmation">Ulangi kata sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>

            <fieldset style="border:0;padding:0;margin:18px 0 0">
                <legend style="font-weight:800;font-size:14px">Pilih satu kanal untuk kode verifikasi</legend>
                <label class="choice"><input type="radio" name="channel" value="email" @checked(old('channel', 'email') === 'email')> Email</label>
                <label class="choice"><input type="radio" name="channel" value="whatsapp" @checked(old('channel') === 'whatsapp')> WhatsApp</label>
            </fieldset>
            <div id="whatsapp-field">
                <label for="whatsapp_phone">Nomor WhatsApp</label>
                <input id="whatsapp_phone" name="whatsapp_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="32" value="{{ old('whatsapp_phone') }}">
                <div class="help">Format Indonesia, misalnya 0812… atau 62812…</div>
                @error('whatsapp_phone')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <button type="submit">Buat akun dan kirim kode</button>
        </form>
        <p class="fine">Akun gratis tidak otomatis membuat trial, langganan, atau akses produk. Sekolah baru menunggu aktivasi terpisah.</p>
        <p class="bottom">Sudah punya akun? <a href="{{ route('member.login') }}">Masuk ke Area Member</a></p>
    </main>
</div>
<script>
(() => {
    const form = document.getElementById('member-register-form');
    const field = document.getElementById('whatsapp-field');
    const phone = document.getElementById('whatsapp_phone');
    const update = () => {
        const whatsapp = form.querySelector('input[name="channel"]:checked')?.value === 'whatsapp';
        field.hidden = !whatsapp;
        phone.disabled = !whatsapp;
        phone.required = whatsapp;
    };
    form.querySelectorAll('input[name="channel"]').forEach((radio) => radio.addEventListener('change', update));
    update();
})();
</script>
</body>
</html>
