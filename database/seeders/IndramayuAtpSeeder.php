<?php

namespace Database\Seeders;

use App\Models\Paud\PaudLearningObjective;
use Illuminate\Database\Seeder;

class IndramayuAtpSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // ================= 1. NILAI AGAMA DAN BUDI PEKERTI =================
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mengenal Ajaran Agama/Kepercayaan yang Dianut', 'Murid mengenal nama Tuhannya sesuai dengan agama yang dianutnya.'],
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mengenal Ajaran Agama/Kepercayaan yang Dianut', 'Murid mengenal simbol yang berkaitan dengan agama yang dianut.'],
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mengenal Ajaran Agama/Kepercayaan yang Dianut', 'Murid membedakan kegiatan ibadah sesuai dengan agama yang dianutnya.'],
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mengenal Ajaran Agama/Kepercayaan yang Dianut', 'Murid menerapkan nilai-nilai ajaran agama dalam kehidupan sehari-hari.'],
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mempraktikkan Ajaran Pokok sesuai Agama/Kepercayaan', 'Murid meniru praktik ibadah sederhana sesuai agama/kepercayaannya.'],
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mempraktikkan Ajaran Pokok sesuai Agama/Kepercayaan', 'Murid mempraktikkan kegiatan ibadah sesuai agama/kepercayaannya dengan bimbingan.'],
            ['religion_moral', 'Percaya kepada Tuhan YME & mengenal ajaran agama', 'Mempraktikkan Ajaran Pokok sesuai Agama/Kepercayaan', 'Murid mempraktikkan kegiatan ibadah sesuai agama/kepercayaannya secara mandiri.'],

            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kebersihan Diri', 'Murid mengenali kondisi tubuhnya saat bersih dan kotor.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kebersihan Diri', 'Murid menjelaskan cara melakukan kegiatan bina diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kebersihan Diri', 'Murid menerapkan kegiatan bina diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kebersihan Diri', 'Murid merefleksikan pentingnya kebersihan diri sebagai bentuk rasa syukur kepada Tuhan Yang Maha Esa.'],

            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kesehatan Diri', 'Murid mengenali ciri-ciri tubuh yang sehat.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kesehatan Diri', 'Murid menjelaskan cara merawat kesehatan diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kesehatan Diri', 'Murid dapat menerapkan cara menjaga kesehatan diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Kesehatan Diri', 'Murid merefleksi pentingnya menjaga kesehatan diri sebagai bentuk rasa syukur kepada Tuhan Yang Maha Esa.'],

            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Menjaga Keselamatan Diri', 'Murid mengenali hal-hal yang dapat mengancam keselamatan diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Menjaga Keselamatan Diri', 'Murid membedakan hal-hal yang mengancam dan mendukung keselamatan diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Menjaga Keselamatan Diri', 'Murid menerapkan tindakan yang mendukung keselamatan diri.'],
            ['religion_moral', 'Menghargai diri sendiri & rasa syukur', 'Menjaga Keselamatan Diri', 'Murid merefleksi pentingnya menjaga keselamatan dirinya sebagai bentuk rasa syukur kepada Tuhan Yang Maha Esa.'],

            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Menghargai Sesama Manusia', 'Murid mengenali persamaan dan perbedaan ciri fisik dengan orang lain.'],
            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Menghargai Sesama Manusia', 'Murid mengidentifikasi persamaan dan perbedaan ciri non fisik antara diri dengan orang lain.'],
            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Menghargai Sesama Manusia', 'Murid mulai bisa menerima perbedaan dirinya dan orang lain.'],
            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Menghargai Sesama Manusia', 'Murid merefleksi perbedaan sesama manusia agar dapat saling menghargai.'],

            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Perilaku Akhlak Mulia', 'Murid meniru perilaku akhlak mulia.'],
            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Perilaku Akhlak Mulia', 'Murid menjelaskan perilaku akhlak mulia.'],
            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Perilaku Akhlak Mulia', 'Murid mempraktikkan perilaku akhlak mulia.'],
            ['religion_moral', 'Menghargai sesama manusia & berakhlak mulia', 'Perilaku Akhlak Mulia', 'Murid merefleksikan pentingnya perilaku akhlak mulia dalam kehidupan sehari-hari.'],

            ['religion_moral', 'Menghargai alam & makhluk hidup ciptaan Tuhan', 'Merawat Alam & Makhluk Hidup', 'Murid mengenal alam dan makhluk hidup di sekitarnya.'],
            ['religion_moral', 'Menghargai alam & makhluk hidup ciptaan Tuhan', 'Merawat Alam & Makhluk Hidup', 'Murid menjelaskan cara menjaga alam dan merawat seluruh makhluk ciptaan Tuhan.'],
            ['religion_moral', 'Menghargai alam & makhluk hidup ciptaan Tuhan', 'Merawat Alam & Makhluk Hidup', 'Murid menerapkan cara menjaga alam dan merawat seluruh makhluk ciptaan Tuhan.'],
            ['religion_moral', 'Menghargai alam & makhluk hidup ciptaan Tuhan', 'Merawat Alam & Makhluk Hidup', 'Murid merefleksi dampak kerusakan alam, cara mencegahnya serta cara merawat seluruh makhluk ciptaan Tuhan.'],

            // ================= 2. JATI DIRI =================
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenali Identitas Diri', 'Murid mengenal ciri fisik diri.'],
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenali Identitas Diri', 'Murid menyebutkan informasi tentang dirinya.'],
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenali Identitas Diri', 'Murid menjelaskan identitas dirinya.'],
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenal Minat & Kebutuhan Diri', 'Murid menunjukkan ketertarikan terhadap kesukaannya.'],
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenal Minat & Kebutuhan Diri', 'Murid mampu menghubungkan identitas dirinya dengan lingkungan.'],
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenal Minat & Kebutuhan Diri', 'Murid mampu menghubungkan minat dan kebutuhannya dengan lingkungan dan orang lain.'],
            ['identity', 'Mengenali identitas diri, minat & kebutuhan', 'Mengenal Minat & Kebutuhan Diri', 'Murid merefleksikan minat dan kebutuhannya untuk memilih serta mengambil keputusan sederhana.'],

            ['identity', 'Mengenali kebiasaan di keluarga, sekolah & masyarakat', 'Kebiasaan Keluarga & Lingkungan', 'Murid mengenali rutinitas di keluarga.'],
            ['identity', 'Mengenali kebiasaan di keluarga, sekolah & masyarakat', 'Kebiasaan Keluarga & Lingkungan', 'Murid menjelaskan kebiasaan di lingkungan sekitarnya.'],
            ['identity', 'Mengenali kebiasaan di keluarga, sekolah & masyarakat', 'Kebiasaan Keluarga & Lingkungan', 'Murid membedakan kebiasaan di lingkungan yang berbeda.'],
            ['identity', 'Mengenali kebiasaan di keluarga, sekolah & masyarakat', 'Kebiasaan Keluarga & Lingkungan', 'Murid menghubungkan kebiasaan di keluarga dan nilai-nilai sosial di masyarakat.'],

            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengenal & Mengekspresikan Emosi', 'Murid mengenali beragam emosi dasar.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengenal & Mengekspresikan Emosi', 'Murid membedakan ciri dari ragam emosi dasar.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengenal & Mengekspresikan Emosi', 'Murid menjelaskan sebab-akibat emosi yang dirasakan.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengenal & Mengekspresikan Emosi', 'Murid mengekspresikan emosi dengan berbagai cara.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengenal & Mengekspresikan Emosi', 'Murid menyampaikan secara verbal emosi yang dirasakan.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengelola Emosi', 'Murid memilih strategi sederhana untuk mengelola emosi.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Mengelola Emosi', 'Murid menerapkan strategi regulasi emosi untuk memecahkan masalah.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Membangun Hubungan Sosial Sehat', 'Murid melakukan interaksi sosial secara sederhana.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Membangun Hubungan Sosial Sehat', 'Murid menerima ajakan dan beraktivitas bersama teman.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Membangun Hubungan Sosial Sehat', 'Murid berkolaborasi dan berkomunikasi dalam melakukan aktivitas.'],
            ['identity', 'Mengenali, mengekspresikan & mengelola emosi serta hubungan sosial', 'Membangun Hubungan Sosial Sehat', 'Murid merefleksi pentingnya beraktivitas bersama dengan teman.'],
['identity', 'Mengenali perannya sebagai bagian keluarga, sekolah, masyarakat & WNI', 'Peran di Keluarga, Sekolah & Masyarakat', 'Murid mengenal perannya di keluarga, sekolah, dan masyarakat.'],
['identity', 'Mengenali perannya sebagai bagian keluarga, sekolah, masyarakat & WNI', 'Peran di Keluarga, Sekolah & Masyarakat', 'Murid menerapkan aturan dan norma yang berlaku di keluarga, sekolah, dan masyarakat.'],
['identity', 'Mengenali perannya sebagai bagian keluarga, sekolah, masyarakat & WNI', 'Peran sebagai Warga Negara Indonesia', 'Murid mengenal simbol-simbol negara.'],
['identity', 'Mengenali perannya sebagai bagian keluarga, sekolah, masyarakat & WNI', 'Peran sebagai Warga Negara Indonesia', 'Murid mengidentifikasi keragaman budaya di dalamnya.'],
['identity', 'Mengenali perannya sebagai bagian keluarga, sekolah, masyarakat & WNI', 'Peran sebagai Warga Negara Indonesia', 'Murid merefleksi bahwa dirinya bagian dari warga dunia dengan cara menghargai perbedaan antarmanusia.'],
['identity', 'Memiliki fungsi gerak (motorik kasar, halus, dan taktil)', 'Motorik Kasar, Halus & Taktil', 'Murid melakukan gerakan motorik kasar dengan melibatkan keseimbangan dan kekuatan koordinasi.'],
['identity', 'Memiliki fungsi gerak (motorik kasar, halus, dan taktil)', 'Motorik Kasar, Halus & Taktil', 'Murid mengontrol dan mengoordinasikan gerakan motorik kasar.'],
['identity', 'Memiliki fungsi gerak (motorik kasar, halus, dan taktil)', 'Motorik Kasar, Halus & Taktil', 'Murid melakukan gerakan motorik halus (koordinasi mata dan tangan).'],
['identity', 'Memiliki fungsi gerak (motorik kasar, halus, dan taktil)', 'Motorik Kasar, Halus & Taktil', 'Murid mengontrol dan mengoordinasikan gerakan motorik halus.'],
['identity', 'Memiliki fungsi gerak (motorik kasar, halus, dan taktil)', 'Motorik Kasar, Halus & Taktil', 'Murid mengenali berbagai jenis tekstur dan merespon taktil sesuai konteks aktivitas.'],
// ================= 3. LITERASI & STEAM =================
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Menyimak & Berkomunikasi', 'Murid menyimak dan memahami berbagai informasi yang disampaikan.'],
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Menyimak & Berkomunikasi', 'Murid menjelaskan perasaan dan pikirannya menggunakan kalimat sederhana.'],
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Menyimak & Berkomunikasi', 'Murid mengomunikasikan pikiran dan perasaan dengan komunikasi dua arah.'],
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Pramembaca & Pramenulis', 'Murid menunjukkan ketertarikan terhadap gambar dan teks dengan berbagai cara.'],
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Pramembaca & Pramenulis', 'Murid mengenal bunyi huruf (fonetik) dan mulai merangkai beberapa bunyi huruf.'],
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Pramembaca & Pramenulis', 'Murid memahami makna dari kata sederhana.'],
['literacy_steam', 'Mengenali & memahami informasi, berkomunikasi & pramembaca', 'Pramembaca & Pramenulis', 'Murid membuat rangkaian kata sederhana dan meniru bentuk/simbol.'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bilangan & Operasi Hitung', 'Murid menyebutkan bilangan secara berurutan (membilang/rote counting).'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bilangan & Operasi Hitung', 'Murid membandingkan jumlah (banyak - sedikit) benda yang ada di sekitarnya.'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bilangan & Operasi Hitung', 'Murid memahami representasi bilangan dalam simbol angka.'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bilangan & Operasi Hitung', 'Murid mulai melakukan penjumlahan atau pengurangan sederhana menggunakan alat bantu konkret.'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bentuk, Ruang, Pengukuran & Pola', 'Murid mengenali bentuk geometri sederhana dua dimensi (segitiga, lingkaran, persegi) dan tiga dimensi (kubus, bola, tabung).'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bentuk, Ruang, Pengukuran & Pola', 'Murid mengenali posisi dasar (atas, bawah, depan, belakang, samping, dalam, luar).'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bentuk, Ruang, Pengukuran & Pola', 'Murid melakukan pengukuran dengan menggunakan satuan tidak baku untuk membandingkan atribut benda.'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bentuk, Ruang, Pengukuran & Pola', 'Murid mengenali konsep pagi, siang, dan malam hari serta urutan kejadian.'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bentuk, Ruang, Pengukuran & Pola', 'Murid mengenali dan melanjutkan pola berulang sederhana (warna, bentuk, suara, gerakan).'],
['literacy_steam', 'Kepekaan bilangan, pola, bentuk, pengukuran & waktu', 'Bentuk, Ruang, Pengukuran & Pola', 'Murid menyortir dan mengelompokkan objek/benda berdasarkan atribut tertentu.'],
['literacy_steam', 'Mengamati, memecahkan masalah & sebab akibat (Sains)', 'Sains & Pemecahan Masalah', 'Murid mengenal hubungan sebab akibat dan menyampaikan alasan dari suatu peristiwa.'],
['literacy_steam', 'Mengamati, memecahkan masalah & sebab akibat (Sains)', 'Sains & Pemecahan Masalah', 'Murid mengambil keputusan untuk menyelesaikan masalah sederhana terkait peristiwa.'],
['literacy_steam', 'Mengamati, memecahkan masalah & sebab akibat (Sains)', 'Sains & Pemecahan Masalah', 'Murid terlibat dalam kegiatan eksplorasi, eksperimen, atau penelitian tentang objek/peristiwa.'],
['literacy_steam', 'Menggunakan dan merekayasa teknologi sederhana', 'Teknologi & Rekayasa', 'Murid memahami fungsi alat sederhana untuk memudahkan aktivitas dalam kehidupan sehari-hari.'],
['literacy_steam', 'Menggunakan dan merekayasa teknologi sederhana', 'Teknologi & Rekayasa', 'Murid menggunakan alat dan bahan yang tersedia di sekitarnya untuk memecahkan masalah sederhana.'],
['literacy_steam', 'Mengeksplorasi, mengekspresikan & mengapresiasi seni', 'Karya Seni', 'Murid mengeksplorasi berbagai media seni (visual, musik, tari, drama, dan digital).'],
['literacy_steam', 'Mengeksplorasi, mengekspresikan & mengapresiasi seni', 'Karya Seni', 'Murid mengekspresikan pikiran dan perasaannya melalui berbagai karya seni.'],
['literacy_steam', 'Mengeksplorasi, mengekspresikan & mengapresiasi seni', 'Karya Seni', 'Murid menghargai berbagai karya seni baik yang dibuat oleh dirinya maupun orang lain.'],
// ================= 4. 7 KEBIASAAN ANAK INDONESIA HEBAT =================
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Terbiasa bangun pagi dengan ceria dan siap berangkat ke sekolah tepat waktu.'],
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Rajin melaksanakan ibadah harian sesuai ajaran agama dengan penuh kesadaran.'],
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Aktif berolahraga dan mengikuti kegiatan senam/gerak tubuh dengan penuh semangat.'],
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Membiasakan makan makanan sehat dan bergizi serta minum air putih yang cukup.'],
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Menunjukkan sikap gemar belajar, senang membaca buku cerita, dan antusias mencoba hal baru.'],
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Senang bermasyarakat, menyapa tetangga/teman, dan peduli terhadap lingkungan sekitar.'],
['habits', '7 Kebiasaan Anak Indonesia Hebat', 'Pembiasaan Karakter Harian', 'Membiasakan tidur cepat dan teratur di malam hari agar tubuh bugar keesokan harinya.'],
];
// Ubah enum aspect jika sebelumnya belum mendukung 'habits'
foreach ($items as [$aspect, $subElement, $goal, $phrase]) {
PaudLearningObjective::firstOrCreate(
[
'tenant_id' => null,
'aspect' => $aspect,
'phrase' => $phrase,
],
[
'sub_element' => $subElement,
'learning_goal' => $goal,
'is_active' => true,
]
);
}
}
}

