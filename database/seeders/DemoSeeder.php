<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use App\Models\Core\Tenant;
use App\Models\Paud\PaudReport;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Lembaga Demo
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'paud-demo-nusantara'],
            [
                'name' => 'PAUD Percontohan Nusantara (DEMO)',
                'institution_type' => 'paud',
                'npsn' => '20269999',
                'address' => 'Jl. Pendidikan No. 1, Indramayu, Jawa Barat',
                'phone' => '081234567890',
                'headmaster_name' => 'Hj. Siti Aminah, S.Pd.AUD',
                'active_modules' => ['rapor_paud'],
                'subscription_ends_at' => null, // Demo aktif selamanya
                'is_active' => true,
            ]
        );

        // 2. Buat Akun Operator Sekolah Demo & Guru Demo
        $headmaster = User::firstOrCreate(
            ['email' => 'demo.operator@raporpaud.id'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Operator PAUD Demo',
                'role' => 'tenant_admin',
                'password' => Hash::make('demo12345'),
                'is_active' => true,
            ]
        );

        $teacher = User::firstOrCreate(
            ['email' => 'demo.guru@raporpaud.id'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Nurlaila, S.Pd.',
                'role' => 'teacher',
                'password' => Hash::make('demo12345'),
                'is_active' => true,
            ]
        );

        // 3. Buat Tahun Ajaran & Rombel Kelas Demo
        $period = AcademicPeriod::firstOrCreate(
            ['tenant_id' => $tenant->id, 'academic_year' => '2026/2027', 'name' => 'Semester 1 (Ganjil)'],
            ['report_date' => now(), 'is_active' => true]
        );

        $classGroup = ClassGroup::firstOrCreate(
            ['tenant_id' => $tenant->id, 'academic_period_id' => $period->id, 'name' => 'Kelompok B (Usia 5-6 Tahun)'],
            ['level' => 'TK-B', 'homeroom_teacher_id' => $teacher->id]
        );

        // 4. Buat 3 Data Siswa Contoh
        $studentsData = [
            ['full_name' => 'Muhammad Al-Fatih', 'nickname' => 'Fatih', 'gender' => 'L', 'nis' => '26001'],
            ['full_name' => 'Aisyah Putri Ramadhani', 'nickname' => 'Aisyah', 'gender' => 'P', 'nis' => '26002'],
            ['full_name' => 'Rafka Pratama Wijaya', 'nickname' => 'Rafka', 'gender' => 'L', 'nis' => '26003'],
        ];

        foreach ($studentsData as $s) {
            $student = Student::firstOrCreate(
                ['tenant_id' => $tenant->id, 'full_name' => $s['full_name']],
                [
                    'class_group_id' => $classGroup->id,
                    'nickname' => $s['nickname'],
                    'gender' => $s['gender'],
                    'nis' => $s['nis'],
                    'status' => 'active',
                ]
            );

            // Buat 1 contoh rapor siap cetak untuk siswa pertama
            if ($s['nickname'] === 'Fatih') {
                PaudReport::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'academic_period_id' => $period->id, 'student_id' => $student->id],
                    [
                        'religion_moral_narrative' => 'Pada semester ini, Ananda Fatih menunjukkan perkembangan yang sangat baik dalam mengenal Tuhan Yang Maha Esa, melafalkan doa-doa harian sebelum belajar, serta bersikap santun kepada guru dan teman-teman.',
                        'identity_narrative' => 'Ananda Fatih mampu mengelola emosi dengan baik, mandiri dalam merapikan alat bermain setelah digunakan, serta mau berbagi mainan saat kegiatan kelompok.',
                        'literacy_steam_narrative' => 'Ananda Fatih antusias menyimak cerita bergambar, mengenal bunyi huruf awal namanya, serta mampu membilang benda hingga 15 dengan tepat.',
                        'p5_narrative' => 'Dalam projek bertema Aku Cinta Indonesia, Ananda Fatih berpartisipasi aktif dan penuh semangat saat membuat kolase bendera dan mengenal pakaian adat.',
                        'height_cm' => 112.5,
                        'weight_kg' => 19.2,
                        'sick_days' => 1,
                        'permit_days' => 0,
                        'absent_days' => 0,
                        'teacher_reflection' => 'Terus pertahankan semangat belajar dan kemandirian Ananda Fatih di rumah ya Ayah dan Bunda.',
                        'status' => 'published',
                    ]
                );
            }
        }
    }
}
