<?php

namespace Database\Seeders;

use App\Models\Paud\PaudLearningObjective;
use Illuminate\Database\Seeder;

class PaudLearningObjectiveSeeder extends Seeder
{
    public function run(): void
    {
        $objectives = [
            // 1. Nilai Agama & Budi Pekerti
            ['aspect' => 'religion_moral', 'phrase' => 'mengenal Tuhan Yang Maha Esa dan mempraktikkan ibadah sederhana sesuai agamanya'],
            ['aspect' => 'religion_moral', 'phrase' => 'menjaga kebersihan dan kesehatan diri sebagai bentuk rasa syukur'],
            ['aspect' => 'religion_moral', 'phrase' => 'bersikap jujur, santun, dan mengucapkan kata tolong, maaf, serta terima kasih'],
            ['aspect' => 'religion_moral', 'phrase' => 'menyayangi sesama teman serta merawat tanaman dan hewan di sekitarnya'],

            // 2. Jati Diri
            ['aspect' => 'identity', 'phrase' => 'mengenali dan mengelola emosi diri secara wajar saat bermain bersama teman'],
            ['aspect' => 'identity', 'phrase' => 'menunjukkan sikap mandiri dalam merapikan alat bermain dan perlengkapan pribadi'],
            ['aspect' => 'identity', 'phrase' => 'mau berbagi, bergiliran, dan bekerja sama dalam kegiatan kelompok'],
            ['aspect' => 'identity', 'phrase' => 'melakukan gerakan motorik kasar (berlari, melompat, menjaga keseimbangan) dan motorik halus dengan terkoordinasi'],

            // 3. Literasi & STEAM
            ['aspect' => 'literacy_steam', 'phrase' => 'menyimak cerita dan mengungkapkan pikiran serta perasaannya dengan kalimat sederhana'],
            ['aspect' => 'literacy_steam', 'phrase' => 'mengenal simbol huruf, bunyi huruf awal, dan menunjukkan minat terhadap buku'],
            ['aspect' => 'literacy_steam', 'phrase' => 'membilang benda, mengenal konsep bentuk geometri, warna, dan pola sederhana'],
            ['aspect' => 'literacy_steam', 'phrase' => 'menunjukkan rasa ingin tahu melalui pengamatan dan eksperimen sains sederhana'],
            ['aspect' => 'literacy_steam', 'phrase' => 'mengekspresikan imajinasi melalui karya seni menggambar, mewarnai, atau merakit balok'],

            // 4. Projek P5
            ['aspect' => 'p5', 'phrase' => 'berpartisipasi aktif dan antusias dalam kegiatan projek bertema bersama teman'],
            ['aspect' => 'p5', 'phrase' => 'menghargai perbedaan pendapat dan budaya teman selama kegiatan projek'],
            ['aspect' => 'p5', 'phrase' => 'menunjukkan kepedulian terhadap kebersihan lingkungan sekitar dalam aksi projek'],
        ];

        foreach ($objectives as $item) {
            PaudLearningObjective::firstOrCreate(
                ['aspect' => $item['aspect'], 'phrase' => $item['phrase'], 'tenant_id' => null],
                // Legacy examples have no sub-element or learning goal, so keep them inactive.
                ['is_active' => false]
            );
        }
    }
}
