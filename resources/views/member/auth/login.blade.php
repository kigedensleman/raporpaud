<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Area Member · RaporPAUD</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f8fc;color:#172033;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}.wrap{width:min(480px,100%);margin:0 auto;padding:30px 16px 48px}.brand{display:flex;align-items:center;gap:10px;margin:4px 0 22px;text-decoration:none;color:#172033;font-weight:800}.mark{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#059669,#34d399);color:#fff}.card{padding:24px;border:1px solid #dbe3ee;border-radius:18px;background:#fff;box-shadow:0 10px 26px rgba(15,23,42,.05)}h1{margin:0 0 6px;font-size:29px;line-height:1.2}p{margin:7px 0 16px;color:#64748b}label{display:block;margin:14px 0 6px;font-weight:700;font-size:14px}input{width:100%;min-height:48px;padding:11px 12px;border:1px solid #cbd5e1;border-radius:11px;background:#fff;font:inherit;color:#172033}input:focus{outline:3px solid rgba(16,185,129,.18);border-color:#059669}.errors{margin:14px 0;padding:12px;border-radius:11px;background:#fff1f2;color:#9f1239;border:1px solid #fecdd3}.field-error{margin-top:4px;color:#be123c;font-size:13px}button{width:100%;min-height:49px;margin-top:18px;padding:12px 16px;border:0;border-radius:12px;background:#059669;color:white;font:inherit;font-weight:800;cursor:pointer}button:hover{background:#047857}.bottom{margin:17px 0 0;text-align:center;font-size:14px}.bottom a{color:#047857;font-weight:700}@media(max-width:480px){.wrap{padding:18px 12px 36px}.card{padding:18px}}
    </style>
</head>
<body>
<div class="wrap">
    <a class="brand" href="{{ route('home') }}"><span class="mark">R</span><span>RaporPAUD <small style="display:block;font-size:11px;color:#64748b;font-weight:600">Area Member</small></span></a>
    <main class="card">
        <h1>Masuk Area Member</h1>
        <p>Gunakan email dan kata sandi yang didaftarkan.</p>
        @if ($errors->any())
            <div class="errors" role="alert"><ul style="margin:0;padding-left:20px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="post" action="{{ route('member.login.store') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="255" autocomplete="username" value="{{ old('email') }}" required autofocus>
            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit">Masuk</button>
        </form>
        <p class="bottom">Belum punya akun? <a href="{{ route('member.register') }}">Daftar akun gratis</a></p>
    </main>
</div>
</body>
</html>
