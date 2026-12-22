# Konektor lokal Dapodik → RaporPAUD (prototipe helper Windows)

## Rancangan keamanan

- Web Service Dapodik diakses oleh helper PowerShell pada PC operator. Server RaporPAUD/VPS tidak membuat koneksi masuk ke PC operator dan tidak membaca PostgreSQL Dapodik.
- Key Web Service dimasukkan secara tersembunyi di PC operator setiap sesi. Key tidak dikirim, disimpan, atau dicatat di log RaporPAUD.
- NPSN berasal dari tenant `/app`. Helper memanggil `getSekolah` terlebih dahulu dan berhenti bila NPSN respons tidak sama.
- Hanya field allowlist minimal dari dataset pilihan—murid, rombel, profil sekolah, dan Guru/PTK—yang dikirim melalui HTTPS ke sesi sekali pakai berumur 5 menit. Data masuk ke pratinjau; tidak langsung diterapkan.
- Operator harus memberi persetujuan lokal sebelum helper mengambil dan mengirim data. Tidak ada port Dapodik/PostgreSQL yang dibuka ke internet.
- Profil sekolah tidak mengubah NPSN; logo tetap unggah manual. Guru/PTK hanya memakai ID Dapodik + nama; akun existing dipetakan manual, tidak membuat login baru.

## Status

Helper tetap prototipe untuk staging dan **belum diuji pada Windows** atau ditandatangani code-signing. ZIP dibuat khusus saat diunduh dari halaman `/app`, dengan origin HTTPS `APP_URL` dipin di skrip helper; paket generik tidak disajikan. Jangan pasang dari salinan ZIP lama atau gunakan data sekolah nyata sebelum review dan uji Windows. Alur unggah CSV manual masih tersedia sebagai fallback.

## Alur operator yang direncanakan

1. Admin sekolah masuk ke `/app` dan membuka menu **Impor Dapodik**.
2. NPSN ditampilkan dari profil tenant. Operator memilih Rombel dan/atau Murid; impor Murid mensyaratkan Rombel atau pemetaan yang sudah ada.
3. Aplikasi membuat tiket impor sementara lalu membuka handler lokal `raporpaud-dapodik://` yang terdaftar saat pemasangan helper.
4. Helper meminta alamat Web Service yang dapat dijangkau PC operator dan key tersembunyi. Pastikan alamat hanya lokal/LAN/Tailscale yang diizinkan.
5. Helper hanya menerima origin yang dipin dalam ZIP khusus situs tersebut, memverifikasi NPSN melalui `getSekolah`, meminta persetujuan `EXPORT`, mengambil data yang dipilih, mengirim allowlist melalui HTTPS, lalu membuka halaman pratinjau dari origin yang sama.
6. Operator meninjau NPSN, ringkasan, konflik dan pemetaan sebelum mengonfirmasi penerapan. Penerapan dilakukan secara transaksional.

## Pemasangan helper pada Windows

Saat ini halaman `/app` masih menyediakan ZIP staging dengan skrip pemasangan PowerShell per-user. Wizard `.exe` belum dibangun atau dipublikasikan. Sumber wizard Inno Setup dan skrip build per-origin ada di `tools/dapodik/installer/`; build perlu dilakukan di Windows dengan Inno Setup 6, diuji, lalu ditandatangani sebelum dipublikasikan. Jangan menampilkan tautan `.exe` sebelum artefak rilis tersedia dan tervalidasi.

ZIP staging: ekstrak lokal, baca `README-INSTALL.md`, lalu jalankan `Install-Helper.ps1` dari PowerShell. Pemasangan memakai `HKEY_CURRENT_USER` dan tidak memerlukan hak administrator. Untuk mencopot, jalankan `Uninstall-Helper.ps1` dari paket.

## Data yang diekspor

- Murid: NPSN, ID Dapodik, ID rombel, nama, NIS/NISN, jenis kelamin, tempat/tanggal lahir, dan nama rombel bila tersedia.
- Rombel: NPSN, ID rombel, nama, tingkat, semester ID, dan ID guru/wali kelas jika tersedia pada respons.
- Profil sekolah: NPSN untuk validasi, nama, alamat sekolah, telepon sekolah, dan nama pimpinan jika tersedia.
- Guru/PTK: ID PTK Dapodik dan nama; tidak mengimpor NIK, NIP/NUPTK, alamat/kontak pribadi, foto, akun, atau password.
- Murid: NPSN, ID Dapodik, ID rombel, nama, NIS/NISN, jenis kelamin, tempat/tanggal lahir, dan nama rombel bila tersedia. Data ini tetap data pribadi dan hanya diambil atas pilihan serta persetujuan operator.

Jangan unggah CSV, key, atau data anak ke chat. Uji helper hanya pada tenant staging dengan NPSN yang cocok dan persetujuan operator/sekolah.
