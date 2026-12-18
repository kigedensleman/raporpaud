<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Kode — {{ $tenant->name }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f3f7f6;color:#17332e;font:16px/1.5 system-ui,-apple-system,Segoe UI,sans-serif}.wrap{max-width:460px;margin:8vh auto;padding:24px}.card{background:#fff;border:1px solid #d9e7e2;border-radius:18px;padding:28px;box-shadow:0 12px 36px #1231}.brand{color:#047857;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.08em}h1{font-size:26px;line-height:1.2;margin:10px 0 6px}.school{margin:0 0 22px;color:#526862}.notice{padding:12px 14px;background:#eff6ff;color:#1e40af;border-radius:10px;margin:14px 0;font-size:14px}.field{display:block;font-weight:650;margin:18px 0 7px}input{width:100%;border:1px solid #bdcec8;border-radius:10px;padding:13px;font:inherit;letter-spacing:.25em;text-align:center}button{width:100%;border:0;border-radius:10px;background:#059669;color:white;padding:13px;font:700 15px system-ui;cursor:pointer;margin-top:18px}.error{color:#b91c1c;font-size:13px;margin-top:5px}a{color:#047857}
    </style>
</head>
<body>
    <main class="wrap">
        <section class="card">
            <div class="brand">RaporPAUD · Portal Orang Tua</div>
            <h1>Masukkan kode OTP</h1>
            <p class="school">{{ $tenant->name }}</p>

            @if (session('status'))
                <div class="notice" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('parent.verify-otp', ['tenant' => $tenant->slug]) }}">
                @csrf
                <label class="field" for="code">Kode 6 digit dari WhatsApp</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="••••••" required>
                @error('code') <div class="error">Kode harus terdiri dari 6 angka.</div> @enderror
                <button type="submit">Verifikasi dan masuk</button>
            </form>
            <p style="margin:16px 0 0;font-size:14px"><a href="{{ route('parent.login', ['tenant' => $tenant->slug]) }}">Kembali dan minta kode baru</a></p>
        </section>
    </main>
</body>
</html>
