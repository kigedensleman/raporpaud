<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layanan Member · RaporPAUD</title>
    <style>
        :root{--ink:#172033;--muted:#64748b;--line:#dbe3ee;--green:#047857;--pale:#ecfdf5;--bg:#f5f8fc}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}main{width:min(900px,100%);margin:0 auto;padding:24px 16px 56px}header{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin:8px 0 20px}.eyebrow{color:var(--green);font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}h1{margin:5px 0 4px;font-size:clamp(26px,7vw,36px);line-height:1.15}h2{margin:0;font-size:20px}.muted{color:var(--muted);font-size:14px}.card{margin:14px 0;padding:20px;border:1px solid var(--line);border-radius:17px;background:#fff;box-shadow:0 8px 24px rgba(15,23,42,.04)}.school-title{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding-bottom:12px;border-bottom:1px solid var(--line)}.badge{display:inline-block;padding:4px 9px;border-radius:999px;background:#fff7ed;color:#9a3412;font-size:12px;font-weight:800}.product{display:grid;grid-template-columns:1fr auto;align-items:center;gap:16px;padding:16px 0;border-bottom:1px solid #eef2f7}.product:last-child{border-bottom:0}.product h3{margin:0 0 3px;font-size:17px}.product p{margin:3px 0;color:var(--muted);font-size:14px}.button{display:inline-flex;align-items:center;justify-content:center;min-height:43px;padding:9px 14px;border:0;border-radius:11px;background:var(--green);color:#fff;font:inherit;font-size:14px;font-weight:800;cursor:pointer;text-decoration:none}.button:hover{background:#065f46}.button.secondary{border:1px solid var(--line);background:#fff;color:var(--ink)}.status{display:inline-block;padding:7px 11px;border-radius:10px;background:#fff7ed;color:#9a3412;font-size:13px;font-weight:800}.status.done{background:#ecfdf5;color:#065f46}.alert{margin:12px 0;padding:12px 14px;border-radius:12px}.success{background:var(--pale);color:#065f46;border:1px solid #a7f3d0}.error{background:#fff1f2;color:#9f1239;border:1px solid #fecdd3}.notice{margin:0 0 14px;padding:13px 15px;border-radius:12px;background:#eff6ff;color:#1e3a8a;border:1px solid #bfdbfe;font-size:14px}.empty{text-align:center;padding:24px 10px;color:var(--muted)}.header-link{flex-shrink:0;margin-top:8px;padding:8px 11px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--ink);font-size:13px;font-weight:700;text-decoration:none}.header-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}@media(max-width:560px){main{padding:18px 12px 40px}header{display:block}.header-actions{justify-content:flex-start}.product{grid-template-columns:1fr}.button{width:100%}.card{padding:16px}}
    </style>
</head>
<body>
<main>
    <header>
        <div>
            <div class="eyebrow">Area Member</div>
            <h1>Layanan</h1>
            <p class="muted">Ajukan peninjauan layanan untuk sekolah yang terhubung ke akun Anda.</p>
        </div>
        <div class="header-actions">
            <a class="header-link" href="{{ route('member.schools.create') }}">Sekolah Saya</a>
            <form method="post" action="{{ route('member.logout') }}">
                @csrf
                <button class="header-link" type="submit">Keluar</button>
            </form>
        </div>
    </header>

    <div class="notice">Pengajuan ini hanya masuk antrean peninjauan operator. Tidak ada harga, pembayaran, aktivasi sekolah, trial, langganan, atau akses produk yang dibuat otomatis.</div>

    @if (session('status'))<div class="alert success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert error" role="alert"><ul style="margin:0;padding-left:20px">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @forelse ($schools as $school)
        <section class="card" aria-labelledby="school-{{ $school->id }}">
            <div class="school-title">
                <div>
                    <h2 id="school-{{ $school->id }}">{{ $school->name }}</h2>
                    <div class="muted">NPSN {{ $school->npsn ?: '—' }} · {{ $school->slug }}</div>
                </div>
                @if (! $school->is_active)<span class="badge">Sekolah menunggu aktivasi</span>@else<span class="status done">Sekolah aktif</span>@endif
            </div>

            @forelse ($products as $product)
                @php($key = $school->id . ':' . $product->id)
                @php($requestRecord = $requests->get($key))
                @php($subscription = $subscriptions->get($key))
                <div class="product">
                    <div>
                        <h3>{{ $product->name }}</h3>
                        @if ($product->tagline)<p>{{ $product->tagline }}</p>@endif
                        @if ($product->description)<p>{{ $product->description }}</p>@endif
                    </div>
                    <div>
                        @if ($requestRecord && $requestRecord->status === \App\Models\Core\ServiceActivationRequest::STATUS_PENDING_REVIEW)
                            <span class="status">Menunggu peninjauan operator</span>
                        @elseif ($subscription)
                            <span class="status done">Sudah memiliki catatan layanan</span>
                        @else
                            <form method="post" action="{{ route('member.service-requests.store') }}">
                                @csrf
                                <input type="hidden" name="tenant_id" value="{{ $school->id }}">
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button class="button" type="submit">Ajukan layanan</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="empty">Belum ada layanan yang tersedia untuk pengajuan.</p>
            @endforelse
        </section>
    @empty
        <section class="card empty">
            <h2>Belum ada sekolah</h2>
            <p>Daftarkan sekolah dan verifikasi kontak Member terlebih dahulu.</p>
            <a class="button" href="{{ route('member.schools.create') }}">Buka Sekolah Saya</a>
        </section>
    @endforelse
</main>
</body>
</html>
