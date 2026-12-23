<?php

namespace Tests\Feature;

use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\DapodikImportSession;
use App\Models\Academic\Student;
use App\Models\Catalog\Product;
use App\Models\Core\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DapodikCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $operator;
    private AcademicPeriod $period;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->tenant = Tenant::create([
            'name' => 'PAUD Uji',
            'slug' => 'paud-uji',
            'institution_type' => 'paud',
            'npsn' => '12345678',
            'is_active' => true,
        ]);
        $this->operator = User::create([
            'name' => 'Operator Uji',
            'email' => 'operator@example.test',
            'password' => 'password',
            'tenant_id' => $this->tenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        Product::create([
            'slug' => 'raporpaud',
            'name' => 'RaporPAUD',
            'status' => 'active',
            'is_active' => true,
            'is_public' => true,
        ]);
        $this->period = AcademicPeriod::create([
            'tenant_id' => $this->tenant->id,
            'academic_year' => '2026/2027',
            'name' => 'Semester 1',
            'is_active' => true,
        ]);

        $this->actingAs($this->operator);
    }

    public function test_preview_then_apply_creates_class_and_maps_students_by_dapodik_ids(): void
    {
        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), $this->uploadPayload())
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('class_groups', 0);
        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('Ringkasan pratinjau')
            ->assertSee('Belum ada perubahan', false);

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'apply',
            'confirm_npsn' => $this->tenant->npsn,
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $class = ClassGroup::query()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $student = Student::query()->where('tenant_id', $this->tenant->id)->firstOrFail();
        $this->assertSame('R-DAP-01', $class->dapodik_id);
        $this->assertSame($class->id, $student->class_group_id);
        $this->assertSame('PD-DAP-01', $student->dapodik_id);
        $this->assertSame('Murid Uji', $student->full_name);
    }

    public function test_wrong_source_npsn_blocks_preview_and_does_not_write_records(): void
    {
        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), $this->uploadPayload('99999999'))
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('NPSN sumber tidak cocok');
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('class_groups', 0);
    }

    public function test_existing_nisn_without_exact_dapodik_match_is_a_conflict_not_an_auto_merge(): void
    {
        Student::create([
            'tenant_id' => $this->tenant->id,
            'full_name' => 'Siswa Lama',
            'gender' => 'L',
            'nisn' => '0012345678',
            'status' => 'active',
        ]);

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), $this->uploadPayload('12345678', '0012345678'))
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('konflik identitas NIS/NISN');
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('class_groups', 0);
    }

    public function test_existing_nis_without_exact_dapodik_match_is_also_a_conflict(): void
    {
        Student::create([
            'tenant_id' => $this->tenant->id,
            'full_name' => 'Siswa Lama',
            'gender' => 'L',
            'nis' => '1001',
            'status' => 'active',
        ]);

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), $this->uploadPayload('12345678', '0098765432'))
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('konflik identitas NIS/NISN');
        $this->assertDatabaseCount('students', 1);
        $this->assertDatabaseCount('class_groups', 0);
    }

    public function test_database_failure_rolls_back_preceding_class_changes(): void
    {
        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), $this->uploadPayload())
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        DB::statement("CREATE TRIGGER fail_dapodik_student_insert BEFORE INSERT ON students BEGIN SELECT RAISE(ABORT, 'forced student insert failure'); END");

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'apply',
            'confirm_npsn' => $this->tenant->npsn,
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->assertDatabaseCount('class_groups', 0);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_helper_download_pins_the_configured_https_origin_into_the_zip(): void
    {
        config(['app.url' => 'https://raporpaud.test']);

        $response = $this->get(route('app.dapodik-helper.download', ['tenant' => $this->tenant->slug]));
        $response->assertOk()->assertDownload('raporpaud-dapodik-helper.zip');

        $archivePath = $response->baseResponse->getFile()->getPathname();
        $archive = new \ZipArchive();
        $this->assertSame(true, $archive->open($archivePath));
        try {
            $helper = $archive->getFromName('RaporPAUD-DapodikHelper.ps1');
            $this->assertIsString($helper);
            $this->assertStringContainsString(base64_encode('https://raporpaud.test'), $helper);
            $this->assertStringNotContainsString('__RAPORPAUD_TRUSTED_APP_ORIGIN_B64__', $helper);
        } finally {
            $archive->close();
            @unlink($archivePath);
        }
    }

    public function test_helper_download_rejects_untrusted_http_app_url(): void
    {
        config(['app.url' => 'http://raporpaud.example']);

        $this->get(route('app.dapodik-helper.download', ['tenant' => $this->tenant->slug]))
            ->assertStatus(503);
    }

    public function test_helper_ticket_upload_is_single_use_and_returns_preview_to_same_tenant(): void
    {
        config(['app.url' => 'https://raporpaud.test']);

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'start_helper',
            'datasets' => ['classes', 'students'],
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $helperUrl = session('dapodik_helper_launch_url');
        $this->assertIsString($helperUrl);
        parse_str((string) parse_url($helperUrl, PHP_URL_QUERY), $query);
        $session = DapodikImportSession::query()->firstOrFail();
        $this->assertSame('awaiting_helper', $session->status);
        $this->assertSame('12345678', $query['npsn']);
        $this->assertSame(hash('sha256', $query['secret']), $session->secret_hash);

        $response = $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', "\xEF\xBB\xBF\"NPSN Dapodik\",\"ID Rombel Dapodik\",\"Nama Kelompok Kelas\",\"Tingkat\",\"Semester ID\"\n12345678,R-1,Kelompok A,TK-A,SEM-01"),
            'student_csv' => UploadedFile::fake()->createWithContent('students.csv', "\xEF\xBB\xBF\"NPSN Dapodik\",\"ID Dapodik\",\"ID Rombel Dapodik\",\"Nama Lengkap\",\"Jenis Kelamin (L/P)\",\"NIS\",\"NISN\",\"Tempat Lahir\",\"Tanggal Lahir\",\"Kelompok Kelas\"\n12345678,PD-1,R-1,Murid Uji,L,1001,0012345678,Jakarta,2021-05-12,Kelompok A"),
        ], ['Authorization' => 'Bearer ' . $query['secret']]);

        $response->assertAccepted()->assertJsonPath('status', 'uploaded');
        $this->assertDatabaseHas('dapodik_import_sessions', [
            'id' => $session->id,
            'status' => 'uploaded',
        ]);

        $previewUrl = $response->json('preview_url');
        $this->get($previewUrl)->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));
        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('Ringkasan pratinjau')
            ->assertSee('Belum ada perubahan', false);
        $this->assertDatabaseCount('students', 0);

        $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', 'duplicate'),
            'student_csv' => UploadedFile::fake()->createWithContent('students.csv', 'duplicate'),
        ], ['Authorization' => 'Bearer ' . $query['secret']])->assertStatus(409);
    }

    public function test_helper_can_preview_school_profile_and_link_existing_teacher_accounts(): void
    {
        config(['app.url' => 'https://raporpaud.test']);
        $teacher = User::create([
            'name' => 'Guru Akun Uji',
            'email' => 'guru@example.test',
            'password' => 'password',
            'tenant_id' => $this->tenant->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'start_helper',
            'datasets' => ['school', 'teachers'],
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $helperUrl = session('dapodik_helper_launch_url');
        parse_str((string) parse_url($helperUrl, PHP_URL_QUERY), $query);
        $session = DapodikImportSession::query()->firstOrFail();
        $schoolCsv = "\xEF\xBB\xBF\"NPSN Dapodik\",\"Nama Sekolah\",\"Alamat Sekolah\",\"Telepon Sekolah\",\"Nama Pimpinan\"\n12345678,PAUD Uji Baru,Jalan Contoh 1,0215551234,Kepala Uji\n";
        $teacherCsv = "\xEF\xBB\xBF\"NPSN Dapodik\",\"ID PTK Dapodik\",\"Nama Guru\"\n12345678,PTK-001,Guru Sumber\n";

        $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', "\xEF\xBB\xBF\"NPSN Dapodik\",\"ID Rombel Dapodik\",\"Nama Kelompok Kelas\",\"Tingkat\",\"Semester ID\"\n12345678,UNSELECTED,Must Not Import,TK,SEM-01\n"),
            'school_csv' => UploadedFile::fake()->createWithContent('school.csv', $schoolCsv),
            'teacher_csv' => UploadedFile::fake()->createWithContent('teachers.csv', $teacherCsv),
        ], ['Authorization' => 'Bearer ' . $query['secret']])->assertAccepted();

        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug, 'helper_session' => $session->id]))
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));
        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('PAUD Uji Baru')
            ->assertSee('Guru Sumber')
            ->assertSee('Guru Akun Uji');

        $this->assertSame('PAUD Uji', $this->tenant->fresh()->name);
        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'apply',
            'confirm_npsn' => $this->tenant->npsn,
            'teacher_map' => ['PTK-001' => (string) $teacher->id],
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->assertDatabaseHas('tenants', [
            'id' => $this->tenant->id,
            'name' => 'PAUD Uji Baru',
            'address' => 'Jalan Contoh 1',
            'phone' => '0215551234',
            'headmaster_name' => 'Kepala Uji',
            'npsn' => '12345678',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'dapodik_ptk_id' => 'PTK-001',
            'name' => 'Guru Akun Uji',
        ]);
        $this->assertDatabaseCount('class_groups', 0);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_teacher_mapping_assigns_dapodik_homeroom_teacher_to_imported_class(): void
    {
        config(['app.url' => 'https://raporpaud.test']);
        $teacher = User::create([
            'name' => 'Guru Wali',
            'email' => 'wali@example.test',
            'password' => 'password',
            'tenant_id' => $this->tenant->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'start_helper',
            'datasets' => ['classes', 'teachers'],
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));
        parse_str((string) parse_url(session('dapodik_helper_launch_url'), PHP_URL_QUERY), $query);
        $session = DapodikImportSession::query()->firstOrFail();
        $classCsv = "\xEF\xBB\xBF\"NPSN Dapodik\",\"ID Rombel Dapodik\",\"Nama Kelompok Kelas\",\"Tingkat\",\"Semester ID\",\"ID Guru Dapodik\"\n12345678,R-PTK-1,Kelompok Wali,TK-A,SEM-01,PTK-001\n";
        $teacherCsv = "\xEF\xBB\xBF\"NPSN Dapodik\",\"ID PTK Dapodik\",\"Nama Guru\"\n12345678,PTK-001,Guru Wali\n";

        $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', $classCsv),
            'teacher_csv' => UploadedFile::fake()->createWithContent('teachers.csv', $teacherCsv),
        ], ['Authorization' => 'Bearer ' . $query['secret']])->assertAccepted();
        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug, 'helper_session' => $session->id]))
            ->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));
        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))->assertOk();

        $this->post(route('app.dapodik-import', ['tenant' => $this->tenant->slug]), [
            'action' => 'apply',
            'confirm_npsn' => $this->tenant->npsn,
            'teacher_map' => ['PTK-001' => (string) $teacher->id],
        ])->assertRedirect(route('app.dapodik-import', ['tenant' => $this->tenant->slug]));

        $this->assertDatabaseHas('class_groups', [
            'tenant_id' => $this->tenant->id,
            'dapodik_id' => 'R-PTK-1',
            'homeroom_teacher_id' => $teacher->id,
        ]);
    }

    public function test_helper_ticket_expires_and_cannot_upload(): void
    {
        $secret = str_repeat('b', 64);
        $session = DapodikImportSession::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->operator->id,
            'npsn' => $this->tenant->npsn,
            'datasets' => ['classes', 'students'],
            'secret_hash' => hash('sha256', $secret),
            'status' => 'awaiting_helper',
            'expires_at' => now()->subSecond(),
        ]);

        $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', 'expired'),
            'student_csv' => UploadedFile::fake()->createWithContent('students.csv', 'expired'),
        ], ['Authorization' => 'Bearer ' . $secret])->assertStatus(410);

        $this->assertSame([], Storage::disk('local')->allFiles('dapodik-imports/' . $this->tenant->id));
    }

    public function test_helper_ticket_rejects_wrong_secret_without_storing_files(): void
    {
        $session = DapodikImportSession::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->operator->id,
            'npsn' => $this->tenant->npsn,
            'datasets' => ['classes', 'students'],
            'secret_hash' => hash('sha256', 'a-valid-secret-that-is-not-used'),
            'status' => 'awaiting_helper',
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', 'not stored'),
            'student_csv' => UploadedFile::fake()->createWithContent('students.csv', 'not stored'),
        ], ['Authorization' => 'Bearer ' . str_repeat('a', 64)])->assertForbidden();

        $this->assertDatabaseHas('dapodik_import_sessions', ['id' => $session->id, 'status' => 'awaiting_helper']);
        $this->assertSame([], Storage::disk('local')->allFiles('dapodik-imports/' . $this->tenant->id));
    }

    public function test_operator_cannot_import_into_another_tenant(): void
    {
        $other = Tenant::create([
            'name' => 'PAUD Lain',
            'slug' => 'paud-lain',
            'institution_type' => 'paud',
            'npsn' => '87654321',
            'is_active' => true,
        ]);

        $this->get(route('app.dapodik-import', ['tenant' => $other->slug]))->assertNotFound();
    }

    private function uploadPayload(string $npsn = '12345678', string $nisn = '0012345678'): array
    {
        // Match Windows PowerShell Export-Csv: UTF-8 BOM followed by quoted headers.
        $bom = "\xEF\xBB\xBF";

        return [
            'action' => 'preview',
            'class_csv' => UploadedFile::fake()->createWithContent('class-groups.csv', $bom . implode("\n", [
                '"NPSN Dapodik","ID Rombel Dapodik","Nama Kelompok Kelas","Tingkat","Semester ID"',
                "{$npsn},R-DAP-01,Kelompok A,TK-A,SEM-01",
            ])),
            'student_csv' => UploadedFile::fake()->createWithContent('students.csv', $bom . implode("\n", [
                '"NPSN Dapodik","ID Dapodik","ID Rombel Dapodik","Nama Lengkap","Jenis Kelamin (L/P)","NIS","NISN","Tempat Lahir","Tanggal Lahir","Kelompok Kelas"',
                "{$npsn},PD-DAP-01,R-DAP-01,Murid Uji,L,1001,{$nisn},Jakarta,2021-05-12,Kelompok A",
            ])),
        ];
    }
}
