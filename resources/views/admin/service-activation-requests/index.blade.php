<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permintaan Layanan · Operator</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f5f7fb;color:#172033;font:15px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}main{max-width:1180px;margin:0 auto;padding:26px 18px 50px}.top{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:18px}.eyebrow{color:#a16207;font-weight:800;font-size:12px;text-transform:uppercase;letter-spacing:.12em}h1{font-size:30px;line-height:1.2;margin:4px 0 6px}.muted{color:#64748b}.card{background:#fff;border:1px solid #dbe3ee;border-radius:16px;box-shadow:0 8px 24px rgba(15,23,42,.04);overflow:hidden}.note{margin-bottom:14px;padding:12px 14px;border-radius:11px;background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;font-size:14px}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{padding:13px 15px;text-align:left;border-bottom:1px solid #e8edf4;vertical-align:top}th{background:#f8fafc;color:#475569;font-size:12px;text-transform:uppercase;letter-spacing:.05em}tbody tr:last-child td{border-bottom:0}.pill{display:inline-block;padding:4px 9px;border-radius:999px;background:#fff7ed;color:#9a3412;font-size:12px;font-weight:800}.empty{padding:36px;text-align:center;color:#64748b}.pagination{display:flex;justify-content:space-between;align-items:center;padding:13px 16px;border-top:1px solid #e8edf4;font-size:14px}.pagination a{color:#047857;font-weight:700;text-decoration:none}.back{color:#047857;text-decoration:none;font-weight:700;font-size:14px}@media(max-width:600px){main{padding:18px 12px 36px}.top{display:block}.back{display:inline-block;margin-top:12px}}
    </style>
</head>
<body>
<main>
    <div class="top">
        <div>
            <div class="eyebrow">Antrean operator</div>
            <h1>Permintaan Layanan</h1>
            <p class="muted">Daftar ini hanya untuk peninjauan. Membuka antrean tidak mengubah tenant atau entitlement.</p>
        </div>
        <a class="back" href="{{ url('/admin') }}">Kembali ke Admin</a>
    </div>
    <div class="note">Permintaan yang tercatat belum merupakan pembayaran atau persetujuan aktivasi. Proses aktivasi, trial, dan subscription tetap berada pada tahap terpisah.</div>
    <section class="card">
        @if ($requests->isEmpty())
            <div class="empty">Belum ada permintaan layanan yang menunggu peninjauan.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Diajukan</th><th>Sekolah</th><th>Produk</th><th>Pengaju</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($requests as $serviceRequest)
                        <tr>
                            <td>{{ $serviceRequest->created_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td><strong>{{ $serviceRequest->tenant?->name ?? 'Sekolah tidak tersedia' }}</strong><br><span class="muted">NPSN {{ $serviceRequest->tenant?->npsn ?: '—' }} · {{ $serviceRequest->tenant?->slug ?? '—' }}</span></td>
                            <td>{{ $serviceRequest->product?->name ?? 'Produk tidak tersedia' }}</td>
                            <td>{{ $serviceRequest->requestedBy?->name ?? 'Akun tidak tersedia' }}<br><span class="muted">{{ $serviceRequest->requestedBy?->email ?? '—' }}</span></td>
                            <td><span class="pill">Menunggu peninjauan</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if ($requests->hasPages())
                <div class="pagination">{{ $requests->links('pagination::simple-tailwind') }}</div>
            @endif
        @endif
    </section>
</main>
</body>
</html>
