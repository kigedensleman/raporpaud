# Installer Windows RaporPAUD Dapodik Helper

Sumber untuk wizard installer `.exe` per-user berbasis Inno Setup 6. Installer memasang helper ke `%LOCALAPPDATA%`, mendaftarkan protokol `raporpaud-dapodik://` hanya di `HKCU`, tidak meminta Administrator, tidak membuka port, dan menyediakan uninstall Windows.

## Build paket yang origin-pinned

Build harus dilakukan pada mesin Windows rilis yang dipercaya. Jangan membuat installer generik: helper menyematkan origin situs HTTPS yang berhak menerimanya.

1. Pasang Inno Setup 6 dari sumber resminya di mesin build. Pastikan `ISCC.exe` ada di PATH.
2. Dari PowerShell di folder ini jalankan, ganti origin dengan origin aplikasi yang telah diverifikasi:

   ```powershell
   .\Build-Installer.ps1 -TrustedOrigin 'https://smartrapor.web.id'
   ```

   Jika `ISCC.exe` tidak ada di PATH, berikan path secara eksplisit:

   ```powershell
   .\Build-Installer.ps1 -TrustedOrigin 'https://smartrapor.web.id' `
     -InnoCompiler 'C:\Program Files (x86)\Inno Setup 6\ISCC.exe'
   ```

3. Hasil ada di `dist\RaporPAUD-DapodikHelper-Setup.exe`. Skrip build hanya menerima HTTPS; HTTP hanya untuk loopback pengembangan.
4. Uji install, protocol handler, update, dan uninstall pada VM Windows bersih/non-admin sebelum disebarkan. Paket staging sekarang belum code-signed; SmartScreen dapat menampilkan peringatan. Distribusi luas memerlukan sertifikat code-signing organisasi dan verifikasi signature.
5. Jangan menaruh installer pada download publik sebelum rilis diuji, ditandatangani, diberi versi, dan checksum dipublikasikan melalui kanal resmi.

Kunci Web Service Dapodik tidak termasuk dalam installer dan tetap dimasukkan operator secara lokal setiap sesi. `getSekolah` diverifikasi terhadap NPSN tenant sebelum dataset lain diambil.

## Catatan build

Sumber installer menyertakan helper PowerShell, bukan binary hasil compile dari helper. Inno Setup Compiler diperlukan hanya pada mesin pembuat rilis; pengguna akhir akan mendapat wizard EXE normal. Penggantian origin terjadi pada salinan sementara di `%TEMP%`, bukan mengubah source helper. Build gagal jika placeholder origin hilang/duplikat atau bukan origin yang aman.
