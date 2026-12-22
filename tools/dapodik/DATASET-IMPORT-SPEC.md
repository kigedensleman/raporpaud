# Cakupan dataset import Dapodik yang disetujui

Dokumen ini menetapkan pilihan yang boleh diimplementasikan berikutnya. Ini bukan klaim bahwa pilihan Guru/Sekolah sudah aktif di aplikasi. Di versi saat ini helper dan receiver masih hanya menangani Rombel/Murid.

| Pilihan UI yang direncanakan | Endpoint lokal | Field minimum yang boleh diteruskan | Penanganan |
|---|---|---|---|
| Rombel / kelompok kelas | `getRombonganBelajar` | NPSN, ID rombel, nama, tingkat, semester ID | Impor sekarang; jangan hapus rombel karena tidak ada pada respons. |
| Murid | `getPesertaDidik` | NPSN, ID peserta didik, ID rombel, nama, jenis kelamin, NIS/NISN dan tempat/tanggal lahir yang saat ini dipakai modul | Impor sekarang; sensitif, hanya setelah konfirmasi. Butuh rombel atau pemetaan. |
| Profil sekolah | `getSekolah` | NPSN untuk validasi; nama, alamat sekolah, telepon sekolah, nama pimpinan jika field tersedia | Pratinjau. NPSN tidak dapat ditimpa. Field kosong tidak menghapus nilai lokal. Logo tetap unggah manual. |
| Guru/PTK | `getPTK` pada versi yang mendukung endpoint ini | ID PTK Dapodik dan nama saja | Pratinjau daftar; operator tautkan ID ke akun `teacher` yang sudah ada. Tidak membuat user, role, password, atau data login. |

## Pengecualian eksplisit

Jangan memanggil `getPengguna`. Jangan mengimpor NIK, NIP/NUPTK, alamat/kontak pribadi, foto, data keluarga, akun, password, atau field lain yang belum disetujui. Ketersediaan field dan nama endpoint harus diuji pada versi Dapodik yang digunakan; jika field wajib tidak ada atau bentuk respons tidak dikenali, hentikan dataset itu dan tampilkan pesan tanpa membuang isi respons ke log.

## Perubahan aplikasi yang dibutuhkan sebelum pilihan baru ditampilkan

1. Tambah format transfer/helper untuk profil sekolah dan daftar PTK, validasi `datasets` server-side, batas ukuran/baris, tiket sekali pakai dan hash file.
2. Buat pratinjau profil sekolah dan daftar PTK yang terpisah, menampilkan hanya kolom allowlist dan konflik, tanpa menulis data sebelum konfirmasi NPSN.
3. Tambah hubungan ID Dapodik pada akun guru tenant secara nullable dengan indeks unik scoped tenant; buat layar pemetaan hanya ke akun guru yang sudah ada. Jangan cocok otomatis berdasarkan nama.
4. Terapkan seluruh perubahan yang disetujui dalam transaksi; field sumber kosong tidak menghapus nilai lokal dan tidak ada penghapusan otomatis.
5. Uji otomatis dan manual pada staging dengan data sintetis/tenant NPSN cocok terlebih dahulu. Buat migration file sebagai patch saja; jalankan migration atau deployment hanya setelah persetujuan eksplisit.

## Status saat ini

- Implementasi source di workspace kini mencakup pilihan UI, helper PowerShell, receiver, pratinjau, mapping PTK ke akun guru, pemutakhiran profil sekolah, dan migration patch. Perubahan belum diuji runtime karena lingkungan kerja tidak menyediakan PHP/Composer/PowerShell/ISCC.
- Checkbox baru hanya boleh dipasang ke staging setelah migration patch dan seluruh tes lint/feature lulus. Jangan jalankan migration/deployment pada server tanpa persetujuan eksplisit.
- Wizard installer: sumber Inno Setup per-user tersedia, belum dikompilasi, diuji pada Windows, ditandatangani, atau dipublikasikan.
