<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Wilayah lengkap untuk kop/sampul resmi & saklar seksi rapor
            $table->string('village')->nullable()->after('address');      // Desa / Kelurahan
            $table->string('district')->nullable()->after('village');     // Kecamatan
            $table->string('regency')->nullable()->after('district');     // Kabupaten / Kota
            $table->string('province')->nullable()->after('regency');     // Provinsi
            $table->json('report_settings')->nullable()->after('active_modules');
        });

        Schema::table('paud_reports', function (Blueprint $table) {
            // 7 Kebiasaan Anak Indonesia Hebat
            $table->text('habits_narrative')->nullable()->after('p5_photos');
            $table->json('habits_photos')->nullable()->after('habits_narrative');

            // Ceklis BM (Belum Muncul) / SM (Sudah Muncul) per indikator ATP
            $table->json('atp_checklist')->nullable()->after('habits_photos');

            // Refleksi Orang Tua (pada migrasi awal sudah ada parent_feedback, kita pastikan siap pakai)
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['village', 'district', 'regency', 'province', 'report_settings']);
        });

        Schema::table('paud_reports', function (Blueprint $table) {
            $table->dropColumn(['habits_narrative', 'habits_photos', 'atp_checklist']);
        });
    }
};
