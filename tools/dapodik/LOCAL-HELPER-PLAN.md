# Rencana helper lokal Dapodik → RaporPAUD

## Lingkup data yang disetujui untuk pengembangan bertahap

- Rombel dan Murid yang sudah ada tetap didukung.
- Tambahkan profil lembaga dari `getSekolah` untuk field yang memang dimiliki tenant aplikasi: nama, alamat, telepon sekolah, dan nama pimpinan bila tersedia. NPSN wajib identik dengan NPSN tenant; NPSN tidak dapat ditimpa lewat impor. Logo tidak diambil dari Web Service—operator tetap mengunggah logo sendiri.
- Tambahkan daftar Guru/PTK dari `getPTK` (gunakan nama endpoint yang tersedia dan terverifikasi untuk versi Dapodik lokal). Field minimum hanya ID Dapodik dan nama. Tidak membuat akun, password, atau role otomatis. Setelah pratinjau, operator memetakan identitas PTK ke akun guru aplikasi yang telah ada; pemetaan harus eksplisit dan berdasarkan ID Dapodik, bukan nama saja.
- Jangan ambil `getPengguna`, NIK, NIP/NUPTK, tanggal lahir, alamat/kontak pribadi, foto, atau field pribadi lain sebagai bawaan. Field tambahan perlu persetujuan dan alasan kebutuhan tersendiri.
- Akses aplikasi melalui `/app` untuk `tenant_admin` saja.
- NPSN sumber diambil dari NPSN tenant di profil lembaga; helper membandingkannya dengan hasil `getSekolah` sebelum meminta dataset lain.
- Web Service key tidak pernah dimasukkan ke halaman web, dikirim ke VPS, ditulis ke log, atau disimpan oleh helper. Operator memasukkannya secara lokal setiap sesi.
- Helper berjalan di Windows tempat Dapodik dapat dijangkau. Tidak membuka port Dapodik/PostgreSQL ke internet.
- Transfer data yang dipilih operator ke RaporPAUD berlangsung hanya setelah permintaan eksplisit, melalui HTTPS, memakai tiket sekali pakai yang terikat ke tenant/pengguna dan cepat kedaluwarsa.
- Setiap dataset mendapat pratinjau, validasi tenant/NPSN, konfirmasi, dan penerapan transaksional. Field yang kosong di Dapodik tidak boleh menghapus nilai lokal yang ada; data yang hilang dari sumber tidak otomatis dihapus.
- Impor CSV lama dipertahankan sebagai fallback sampai helper lulus seluruh uji.

## Alur yang dituju

1. Operator masuk ke `/app` tenant yang benar dan membuka menu **Impor Dapodik**.
2. Halaman menampilkan NPSN tenant, pilihan Rombel/Murid (murid mensyaratkan rombel baru atau pemetaan yang sudah ada), dan tombol **Mulai impor**.
3. Aplikasi membuat tiket sementara sekali pakai lalu memanggil handler lokal `raporpaud-dapodik://`. Windows meminta izin membuka helper.
4. Helper meminta key secara tersembunyi, melakukan `getSekolah`, memverifikasi NPSN, lalu meminta hanya endpoint dan field allowlist untuk dataset yang dipilih.
5. Helper mengirim hasil ke receiver HTTPS RaporPAUD dengan tiket sekali pakai. Token Web Service Dapodik tetap lokal. Tidak ada port masuk ke PC operator.
6. Aplikasi memvalidasi tenant/NPSN/identitas/rombel, menampilkan pratinjau dan konflik tanpa menulis data akademik.
7. Operator meninjau dan mengonfirmasi NPSN. Aplikasi menerapkan seluruh perubahan yang lolos dalam satu transaksi; baris yang tidak ada di sumber tidak dihapus.

## Status dan langkah berikutnya

1. Source helper, receiver, skema migration patch, importer, pemetaan akun guru yang ada, pratinjau profil sekolah, dan pilihan dataset di `/app` sudah disiapkan di workspace.
2. Migration menambah penyimpanan hash/path untuk dua CSV baru dan kolom `users.dapodik_ptk_id` dengan unique index tenant-scoped. **File migration belum dijalankan** di environment mana pun.
3. Tes feature source mencakup import profil sekolah/PTK dan memastikan dataset yang tidak dipilih tidak diterapkan. Belum dapat dijalankan pada sandbox ini karena PHP, Composer, PowerShell, dan Inno Setup tidak tersedia.
4. Lanjutkan dengan `php artisan test --filter=DapodikCsvImportTest` dan lint PHP/Blade di checkout staging lokal; uji helper pada PC Windows dengan Web Service versi sekolah. Jangan gunakan data sekolah nyata sebelum review dan NPSN cocok.
5. Terapkan patch ke staging dan jalankan migration hanya setelah persetujuan eksplisit pengguna. Jangan deploy ke production.
6. Sumber wizard Inno Setup per-user tersedia di `tools/dapodik/installer/`; EXE belum dibangun, diuji, ditandatangani, atau dipublikasikan. ZIP helper tetap paket uji/fallback saat ini.

## Batasan keamanan

- Helper tidak mengakses database Dapodik secara langsung; hanya Web Service resmi.
- Server RaporPAUD tidak membuat koneksi masuk ke jaringan operator.
- Tiket receiver tidak dapat dipakai untuk membaca data atau mengubah data tenant lain dan hanya berlaku untuk satu impor.
- Data murid tetap merupakan data pribadi. Operator harus memberi persetujuan sebelum mengirimnya ke lingkungan staging/produksi.
- Tenant DEMO NPSN `20269999` tidak boleh menerima ekspor dari sumber NPSN lain; untuk uji demo gunakan data sintetis yang sesuai NPSN demo.
