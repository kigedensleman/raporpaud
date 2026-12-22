# Helper lokal RaporPAUD Dapodik — paket uji Windows

Paket ini untuk uji staging dan dibuat khusus oleh situs RaporPAUD tempat paket diunduh. Origin HTTPS situs tersebut dipin ke helper; helper menolak tautan peluncur atau pratinjau dari origin lain. Helper berjalan di Windows yang dapat menjangkau Web Service Dapodik. Ia meminta key di konsol secara tersembunyi dan tidak menyimpan atau mengirim key ke RaporPAUD.

## Instalasi per-user

1. Unduh ZIP helper hanya dari halaman `/app` tenant yang benar dan ekstrak ke folder lokal. Jangan gunakan ZIP generik atau salinan dari situs lain; setiap unduhan dipin ke origin HTTPS situs tersebut.
2. Baca skrip `Install-Helper.ps1` terlebih dahulu. Paket uji awal belum ditandatangani code-signing; Windows dapat menampilkan peringatan.
3. Dari PowerShell di folder hasil ekstrak, jalankan:

   ```powershell
   powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\Install-Helper.ps1
   ```

4. Instalasi hanya mengubah registrasi protokol pada `HKEY_CURRENT_USER`; tidak membutuhkan administrator dan tidak membuka port masuk.
5. Tutup dan buka ulang browser. Di `/app`, pilih dataset yang dibutuhkan—Rombel, Murid, profil sekolah, dan/atau Guru/PTK—lalu klik **Mulai impor dari Dapodik** dan **Buka helper lokal RaporPAUD**. Murid memerlukan Rombel.

## Saat helper berjalan

- Masukkan alamat Web Service yang dapat dijangkau PC ini (default `http://localhost:5774`; gunakan alamat Tailscale/LAN yang telah diizinkan jika Dapodik berada di PC lain).
- Masukkan key hanya pada prompt tersembunyi di PowerShell.
- Helper meminta `getSekolah` lebih dahulu dan membandingkan NPSN hasilnya dengan tenant aplikasi. Jika berbeda, ia berhenti sebelum meminta dataset lain.
- Setujui transfer secara lokal dengan mengetik `EXPORT`. Hanya field allowlist dari dataset yang dipilih dikirim ke RaporPAUD lewat HTTPS untuk pratinjau. CSV tidak ditulis ke disk oleh helper.
- Profil sekolah hanya meliputi nama, alamat dan telepon sekolah, serta nama pimpinan bila tersedia; NPSN tidak diubah dan logo tetap diunggah manual.
- Guru/PTK diambil sebagai ID Dapodik + nama dari `getPTK`. Operator wajib menautkan tiap ID ke akun guru aktif yang sudah ada; nama akun/login tidak diubah dan tidak ada akun/password baru dibuat. Jika endpoint atau format respons tidak cocok, sesi harus dihentikan dan versi Dapodik diperiksa.
- Browser akan membuka pratinjau. Periksa tenant, NPSN, hitungan, pemetaan, dan konflik sebelum menerapkan.

## Uninstall

Ekstrak paket, lalu jalankan `Uninstall-Helper.ps1`. Ini menghapus handler protokol dan file helper untuk akun Windows saat ini.

Jangan gunakan paket uji yang tidak ditinjau. Jangan mengirim key, CSV, atau data murid ke chat. Uji terlebih dahulu pada tenant staging dengan NPSN yang cocok.
