# Status implementasi helper dan dataset tambahan

## Source yang disiapkan di workspace

- Helper PowerShell sekarang menerima pilihan `classes`, `students`, `school`, dan `teachers`; ia hanya meminta endpoint sesuai pilihan setelah verifikasi `getSekolah`/NPSN serta persetujuan lokal operator.
- Payload profil sekolah dibatasi ke nama, alamat, telepon sekolah, dan nama pimpinan; NPSN hanya untuk pemeriksaan. Logo tidak diekstrak. Payload PTK hanya ID Dapodik + nama.
- Importer mengabaikan dataset yang tidak dipilih, memvalidasi NPSN, menampilkan pratinjau, menerapkan profil sekolah hanya setelah konfirmasi, dan memetakan ID PTK secara manual ke akun guru tenant yang aktif. Nama akun dan login tidak diubah. Rombel dapat menerima homeroom teacher yang dipetakan jika ID tersedia.
- Migration patch menambah kolom path/hash sesi dan `users.dapodik_ptk_id` dengan unique index per tenant. File berada di `database/migrations/2026_12_17_235000_add_school_and_teacher_dapodik_import_fields.php`.
- Tes feature ditambahkan untuk profil sekolah, pemetaan akun guru, penerapan wali kelas, dan memastikan berkas untuk dataset yang tidak dipilih tidak diterapkan.
- Sumber wizard Inno Setup dan skrip build per-origin ada di `tools/dapodik/installer/`; belum ada EXE binary.

## Yang belum dilakukan

- Tidak ada migration, perubahan database, deployment, atau aksi di server staging/production.
- Tes PHP/feature dan lint PowerShell/installer belum dijalankan: runtime PHP, Composer, PowerShell, dan Inno Setup tidak tersedia di lingkungan workspace ini.
- Belum memverifikasi skema respons `getPTK`/`getSekolah` pada versi Dapodik sekolah operator secara live. Uji memakai lingkungan staging dan NPSN cocok wajib dilakukan sebelum penggunaan nyata.
- Belum membangun, menguji di Windows bersih, menandatangani, atau menerbitkan installer `.exe`.

## Urutan aman sebelum rilis

1. Review patch ini pada checkout lokal/staging dan pastikan file source tidak menimpa perubahan lokal lain.
2. Jalankan PHP lint dan `php artisan test --filter=DapodikCsvImportTest`; perbaiki seluruh kegagalan.
3. Verifikasi endpoint/alias field pada Dapodik lokal menggunakan data uji yang aman; jangan mengirim token atau CSV ke chat.
4. Minta persetujuan eksplisit sebelum menjalankan migration/deployment pada staging. Jangan deploy ke production.
5. Build wizard di mesin Windows tepercaya, uji per-user install/uninstall dan protokol custom, lalu code-sign sebelum distribusi luas.
