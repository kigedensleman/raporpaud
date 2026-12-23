<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\DapodikImportSession;
use App\Models\Academic\Student;
use App\Models\Core\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DapodikCsvImportController extends Controller
{
    private const MAX_ROWS = 5000;
    private const MAX_FILE_KB = 10240;

    public function __invoke(Request $request, Tenant $tenant)
    {
        $this->authorizeTenant($request, $tenant);

        if ($request->isMethod('get')) {
            if ($request->filled('helper_session')) {
                $this->attachHelperSession($request, $tenant, (string) $request->query('helper_session'));

                return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug]);
            }

            $pending = $this->pendingImport($request, $tenant);
            $preview = null;

            if ($pending) {
                try {
                    $this->assertPendingFiles($pending, $tenant);
                    $preview = $this->analyze($pending, $tenant);
                } catch (Throwable) {
                    $this->forgetPending($request, $tenant, $pending, 'rejected');
                    $request->session()->flash('error', 'Pratinjau kedaluwarsa atau file sementara tidak valid. Mulai impor kembali.');
                }
            }

            return response()
                ->view('filament.app.pages.dapodik-csv-import', [
                    'tenant' => $tenant,
                    'preview' => $preview,
                    'helperLaunchUrl' => $request->session()->get('dapodik_helper_launch_url'),
                    'teacherAccounts' => $tenant->users()->where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'dapodik_ptk_id']),
                ])
                ->header('Cache-Control', 'no-store, private');
        }

        $action = $request->input('action');

        if ($action === 'cancel') {
            $this->forgetPending($request, $tenant, $this->pendingImport($request, $tenant));

            return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
                ->with('status', 'Pratinjau dibatalkan; tidak ada data Dapodik yang diterapkan.');
        }

        if ($action === 'start_helper') {
            return $this->startHelperSession($request, $tenant);
        }

        if ($action === 'preview') {
            return $this->previewUpload($request, $tenant);
        }

        if ($action === 'apply') {
            return $this->applyImport($request, $tenant);
        }

        abort(400, 'Aksi impor tidak dikenal.');
    }

    private function authorizeTenant(Request $request, Tenant $tenant): void
    {
        $user = $request->user();

        abort_unless($user && app(\App\Services\TenantMembershipAuthorizer::class)->allows($user, $tenant, ['tenant_admin']), 404);
        app(\App\Services\TenantProductAccess::class)->abortUnlessCanEdit($tenant);
        abort_unless(filled($tenant->npsn), 403, 'Isi NPSN lembaga terlebih dahulu.');
    }

    private function startHelperSession(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'datasets' => ['required', 'array', 'min:1'],
            'datasets.*' => ['required', 'string', 'in:classes,students,school,teachers'],
        ]);
        $datasets = array_values(array_unique($validated['datasets']));
        if (in_array('students', $datasets, true) && ! in_array('classes', $datasets, true)) {
            return back()->withErrors(['datasets' => 'Impor murid memerlukan data rombel untuk pemetaan.'])->withInput();
        }

        abort_unless(preg_match('/^\\d{8}$/', (string) $tenant->npsn), 403, 'NPSN lembaga harus terdiri dari 8 digit.');

        $this->forgetPending($request, $tenant, $this->pendingImport($request, $tenant));
        $oldSessions = DapodikImportSession::query()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['awaiting_helper', 'uploaded'])
            ->get();
        foreach ($oldSessions as $oldSession) {
            Storage::disk('local')->deleteDirectory('dapodik-imports/' . $tenant->id . '/' . $oldSession->id);
            $oldSession->update(['status' => 'cancelled']);
        }

        $secret = bin2hex(random_bytes(32));
        $session = DapodikImportSession::create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'user_id' => $request->user()->id,
            'npsn' => (string) $tenant->npsn,
            'datasets' => $datasets,
            'secret_hash' => hash('sha256', $secret),
            'status' => 'awaiting_helper',
            'expires_at' => now()->addMinutes(5),
        ]);

        $returnUrl = route('app.dapodik-import', [
            'tenant' => $tenant->slug,
            'helper_session' => $session->id,
        ]);
        $helperUrl = 'raporpaud-dapodik://import?' . http_build_query([
            'app_url' => rtrim((string) config('app.url'), '/'),
            'session_id' => $session->id,
            'secret' => $secret,
            'npsn' => $session->npsn,
            'datasets' => implode(',', $datasets),
            'return_url' => $returnUrl,
        ]);

        return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
            ->with('dapodik_helper_launch_url', $helperUrl)
            ->with('status', 'Sesi helper dibuat dan berlaku 5 menit. Buka helper lokal untuk mengambil data; key tetap di PC operator.');
    }

    private function attachHelperSession(Request $request, Tenant $tenant, string $sessionId): void
    {
        abort_unless(Str::isUuid($sessionId), 404);
        $helperSession = DapodikImportSession::query()
            ->whereKey($sessionId)
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($helperSession->expires_at->isPast() || $helperSession->status !== 'uploaded') {
            abort(410, 'Sesi helper tidak tersedia atau sudah kedaluwarsa. Mulai impor baru.');
        }

        $pending = [
            'directory' => 'dapodik-imports/' . $tenant->id . '/' . $helperSession->id,
            'class_path' => $helperSession->class_csv_path,
            'student_path' => $helperSession->student_csv_path,
            'class_hash' => $helperSession->class_sha256,
            'student_hash' => $helperSession->student_sha256,
            'school_path' => $helperSession->school_csv_path,
            'school_hash' => $helperSession->school_sha256,
            'teacher_path' => $helperSession->teacher_csv_path,
            'teacher_hash' => $helperSession->teacher_sha256,
            'datasets' => $helperSession->datasets ?? [],
            'tenant_id' => $tenant->id,
            'created_at' => $helperSession->created_at->timestamp,
            'helper_session_id' => $helperSession->id,
        ];

        $this->assertPendingFiles($pending, $tenant);
        $currentPending = $this->pendingImport($request, $tenant);
        if (($currentPending['helper_session_id'] ?? null) !== $helperSession->id) {
            $this->forgetPending($request, $tenant, $currentPending);
        }
        $request->session()->put($this->sessionKey($tenant), $pending);
    }

    private function previewUpload(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'class_csv' => ['required', 'file', 'max:' . self::MAX_FILE_KB],
            'student_csv' => ['required', 'file', 'max:' . self::MAX_FILE_KB],
        ]);

        $this->forgetPending($request, $tenant, $this->pendingImport($request, $tenant));

        $disk = Storage::disk('local');
        $directory = 'dapodik-imports/' . $tenant->id . '/' . Str::uuid();
        $classPath = $validated['class_csv']->storeAs($directory, 'class-groups.csv', 'local');
        $studentPath = $validated['student_csv']->storeAs($directory, 'students.csv', 'local');

        $pending = [
            'directory' => $directory,
            'class_path' => $classPath,
            'student_path' => $studentPath,
            'class_hash' => hash('sha256', $disk->get($classPath)),
            'student_hash' => hash('sha256', $disk->get($studentPath)),
            'tenant_id' => $tenant->id,
            'created_at' => now()->timestamp,
        ];

        try {
            $this->assertPendingFiles($pending, $tenant);
            $this->analyze($pending, $tenant);
        } catch (Throwable $exception) {
            $disk->deleteDirectory($directory);
            report($exception);

            return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
                ->with('error', $exception instanceof RuntimeException
                    ? $exception->getMessage()
                    : 'CSV gagal dibaca. Periksa format berkas, lalu coba unggah kembali.');
        }

        $request->session()->put($this->sessionKey($tenant), $pending);

        return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
            ->with('status', 'Pratinjau siap. Belum ada data yang diubah. Periksa konflik dan ringkasan sebelum menerapkan.');
    }

    private function applyImport(Request $request, Tenant $tenant)
    {
        $request->validate([
            'confirm_npsn' => ['required', 'string', 'in:' . $tenant->npsn],
        ], [
            'confirm_npsn.in' => 'NPSN konfirmasi harus sama persis dengan NPSN lembaga.',
        ]);

        $pending = $this->pendingImport($request, $tenant);
        abort_unless($pending, 419, 'Tidak ada pratinjau aktif. Unggah kedua CSV kembali.');
        try {
            $this->assertPendingFiles($pending, $tenant);
            $analysis = $this->analyze($pending, $tenant);
        } catch (Throwable $exception) {
            report($exception);
            $this->forgetPending($request, $tenant, $pending);

            return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
                ->with('error', 'Pratinjau tidak lagi valid atau CSV gagal dibaca. Unggah kembali kedua berkas.');
        }

        if (! empty($analysis['errors'])) {
            return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
                ->with('error', 'Ada konflik atau data tidak valid. Tidak ada perubahan diterapkan. Perbaiki CSV atau data lembaga, lalu unggah ulang.');
        }

        $teacherUserMap = [];
        if (in_array('teachers', $pending['datasets'] ?? [], true)) {
            $requestedMap = $request->input('teacher_map', []);
            $mappingErrors = [];
            $usedUsers = [];
            if (! is_array($requestedMap)) {
                $requestedMap = [];
                $mappingErrors[] = 'Pemetaan akun guru tidak valid.';
            }
            foreach ($analysis['teachers'] as $teacher) {
                $dapodikId = $teacher['id'];
                $requestedUserId = $requestedMap[$dapodikId] ?? null;
                if ($requestedUserId === null || $requestedUserId === '') {
                    continue;
                }
                if (! is_scalar($requestedUserId) || ! ctype_digit((string) $requestedUserId)) {
                    $mappingErrors[] = 'Pemetaan akun guru tidak valid.';
                    continue;
                }
                $user = User::query()->where('tenant_id', $tenant->id)->where('role', 'teacher')->where('is_active', true)->find((int) $requestedUserId);
                if (! $user) {
                    $mappingErrors[] = 'Pemetaan hanya boleh menunjuk akun guru aktif pada tenant ini.';
                    continue;
                }
                if (isset($usedUsers[$user->id])) {
                    $mappingErrors[] = 'Satu akun guru tidak boleh dipetakan ke lebih dari satu ID PTK.';
                    continue;
                }
                $usedUsers[$user->id] = true;
                $alreadyLinked = User::query()->where('tenant_id', $tenant->id)->where('dapodik_ptk_id', $dapodikId)->first();
                if ($alreadyLinked && (int) $alreadyLinked->id !== (int) $user->id) {
                    $mappingErrors[] = 'ID PTK tersebut sudah ditautkan ke akun guru lain. Periksa pemetaan terlebih dahulu.';
                    continue;
                }
                if (filled($user->dapodik_ptk_id) && $user->dapodik_ptk_id !== $dapodikId) {
                    $mappingErrors[] = 'Akun guru yang dipilih sudah ditautkan ke ID PTK lain.';
                    continue;
                }
                $teacherUserMap[$dapodikId] = (int) $user->id;
            }
            if ($teacherUserMap === [] && count($pending['datasets'] ?? []) === 1) {
                $mappingErrors[] = 'Pilih sedikitnya satu akun guru untuk ditautkan, atau batalkan dataset Guru/PTK ini.';
            }
            if ($mappingErrors !== []) {
                return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
                    ->withErrors(['teacher_map' => array_values(array_unique($mappingErrors))])->withInput();
            }
        }

        try {
            $counts = DB::transaction(function () use ($pending, $tenant, $teacherUserMap): array {
                $datasets = $pending['datasets'] ?? ['classes', 'students'];
                $classRows = in_array('classes', $datasets, true) ? $this->readCsv($pending['class_path'], [
                    'NPSN Dapodik', 'ID Rombel Dapodik', 'Nama Kelompok Kelas', 'Tingkat', 'Semester ID',
                ]) : [];
                $studentRows = in_array('students', $datasets, true) ? $this->readCsv($pending['student_path'], [
                    'NPSN Dapodik', 'ID Dapodik', 'ID Rombel Dapodik', 'Nama Lengkap',
                    'Jenis Kelamin (L/P)', 'NIS', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'Kelompok Kelas',
                ]) : [];
                $needsAcademicPeriod = in_array('classes', $datasets, true) || in_array('students', $datasets, true);
                $period = $needsAcademicPeriod ? $this->activePeriod($tenant) : null;
                $classMap = [];

                foreach ($classRows as $row) {
                    $classValues = [
                        'name' => trim($row['Nama Kelompok Kelas']),
                        'level' => $this->nullableValue($row['Tingkat']),
                        'dapodik_semester_id' => $this->nullableValue($row['Semester ID']),
                    ];
                    $classTeacherId = trim((string) ($row['ID Guru Dapodik'] ?? ''));
                    if ($classTeacherId !== '' && isset($teacherUserMap[$classTeacherId])) {
                        $classValues['homeroom_teacher_id'] = $teacherUserMap[$classTeacherId];
                    }
                    $record = ClassGroup::updateOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'academic_period_id' => $period->id,
                            'dapodik_id' => trim($row['ID Rombel Dapodik']),
                        ],
                        $classValues
                    );
                    $classMap[trim($row['ID Rombel Dapodik'])] = $record->id;
                }

                $created = 0;
                $updated = 0;
                foreach ($studentRows as $row) {
                    $dapodikId = trim($row['ID Dapodik']);
                    $nisn = $this->nullableValue($row['NISN']);
                    $nis = $this->nullableValue($row['NIS']);
                    $student = $this->resolveStudent($tenant, $dapodikId, $nisn, $nis);
                    $isNew = ! $student->exists;

                    $student->tenant_id = $tenant->id;
                    $student->dapodik_id = $dapodikId;
                    $student->full_name = trim($row['Nama Lengkap']);
                    $student->gender = strtoupper(trim($row['Jenis Kelamin (L/P)']));
                    $this->fillWhenPresent($student, 'nis', $nis);
                    $this->fillWhenPresent($student, 'nisn', $nisn);
                    $this->fillWhenPresent($student, 'birth_place', $row['Tempat Lahir']);
                    $this->fillWhenPresent($student, 'birth_date', $row['Tanggal Lahir']);

                    $rombelId = trim($row['ID Rombel Dapodik']);
                    if ($rombelId !== '' && isset($classMap[$rombelId])) {
                        $student->class_group_id = $classMap[$rombelId];
                    } elseif ($rombelId !== '') {
                        $existingClass = ClassGroup::query()
                            ->where('tenant_id', $tenant->id)
                            ->where('academic_period_id', $period->id)
                            ->where('dapodik_id', $rombelId)
                            ->first();
                        if (! $existingClass) {
                            throw new RuntimeException('Rombel tidak ditemukan lagi pada periode aktif saat penerapan.');
                        }
                        $student->class_group_id = $existingClass->id;
                    }
                    if ($isNew) {
                        $student->status = 'active';
                    }
                    $student->save();

                    $isNew ? $created++ : $updated++;
                }

                $schoolUpdated = false;
                if (in_array('school', $datasets, true)) {
                    $schoolRows = $this->readCsv($pending['school_path'], [
                        'NPSN Dapodik', 'Nama Sekolah', 'Alamat Sekolah', 'Telepon Sekolah', 'Nama Pimpinan',
                    ]);
                    $school = $schoolRows[0] ?? [];
                    foreach ([
                        'Nama Sekolah' => 'name',
                        'Alamat Sekolah' => 'address',
                        'Telepon Sekolah' => 'phone',
                        'Nama Pimpinan' => 'headmaster_name',
                    ] as $source => $attribute) {
                        $value = $this->nullableValue($school[$source] ?? null);
                        if ($value !== null) {
                            $tenant->{$attribute} = $value;
                            $schoolUpdated = true;
                        }
                    }
                    if ($schoolUpdated) {
                        $tenant->save();
                    }
                }

                $teachersLinked = 0;
                if (in_array('teachers', $datasets, true)) {
                    foreach ($this->readCsv($pending['teacher_path'], [
                        'NPSN Dapodik', 'ID PTK Dapodik', 'Nama Guru',
                    ]) as $teacherRow) {
                        $dapodikId = trim($teacherRow['ID PTK Dapodik']);
                        $userId = $teacherUserMap[$dapodikId] ?? null;
                        if ($userId === null) {
                            throw new RuntimeException('Pemetaan akun guru tidak lagi valid saat penerapan.');
                        }
                        User::query()->where('tenant_id', $tenant->id)->where('role', 'teacher')->whereKey($userId)
                            ->update(['dapodik_ptk_id' => $dapodikId]);
                        $teachersLinked++;
                    }
                }

                return [
                    'classes' => count($classRows),
                    'created' => $created,
                    'updated' => $updated,
                    'school_updated' => $schoolUpdated,
                    'teachers_linked' => $teachersLinked,
                ];
            });
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
                ->with('error', 'Impor dibatalkan. Tidak ada perubahan yang tersimpan. Periksa data kelas aktif dan konflik NIS/NISN.');
        }

        $this->forgetPending($request, $tenant, $pending, 'applied');

        return redirect()->route('app.dapodik-import', ['tenant' => $tenant->slug])
            ->with('status', "Impor selesai: {$counts['classes']} rombel diperiksa; {$counts['created']} murid baru; {$counts['updated']} murid diperbarui; "
                . ($counts['school_updated'] ? 'profil sekolah diperbarui; ' : '')
                . "{$counts['teachers_linked']} akun guru ditautkan. Data yang tidak ada di sumber tidak dihapus.");
    }

    private function analyze(array $pending, Tenant $tenant): array
    {
        $errors = [];
        $datasets = $pending['datasets'] ?? ['classes', 'students'];
        $needsAcademicPeriod = in_array('classes', $datasets, true) || in_array('students', $datasets, true);
        $periods = $needsAcademicPeriod ? $tenant->academicPeriods()->where('is_active', true)->get() : collect();
        if ($needsAcademicPeriod && $periods->count() !== 1) {
            $errors[] = 'Harus ada tepat satu tahun/semester aktif di /app sebelum impor Dapodik.';
            $period = null;
        } else {
            $period = $needsAcademicPeriod ? $periods->first() : null;
        }

        $classRows = in_array('classes', $datasets, true) ? $this->readCsv($pending['class_path'], [
            'NPSN Dapodik', 'ID Rombel Dapodik', 'Nama Kelompok Kelas', 'Tingkat', 'Semester ID',
        ]) : [];
        $studentRows = in_array('students', $datasets, true) ? $this->readCsv($pending['student_path'], [
            'NPSN Dapodik', 'ID Dapodik', 'ID Rombel Dapodik', 'Nama Lengkap',
            'Jenis Kelamin (L/P)', 'NIS', 'NISN', 'Tempat Lahir', 'Tanggal Lahir', 'Kelompok Kelas',
        ]) : [];
        $schoolRows = in_array('school', $datasets, true) ? $this->readCsv($pending['school_path'], [
            'NPSN Dapodik', 'Nama Sekolah', 'Alamat Sekolah', 'Telepon Sekolah', 'Nama Pimpinan',
        ]) : [];
        $teacherRows = in_array('teachers', $datasets, true) ? $this->readCsv($pending['teacher_path'], [
            'NPSN Dapodik', 'ID PTK Dapodik', 'Nama Guru',
        ]) : [];

        if (count($classRows) > self::MAX_ROWS || count($studentRows) > self::MAX_ROWS || count($teacherRows) > self::MAX_ROWS) {
            $errors[] = 'Batas impor adalah ' . self::MAX_ROWS . ' baris per CSV.';
        }

        $schoolPreview = null;
        if (in_array('school', $datasets, true)) {
            if (count($schoolRows) !== 1) {
                $errors[] = 'CSV profil sekolah harus berisi tepat satu baris.';
            } else {
                $school = $schoolRows[0];
                $this->validateNpsn($school['NPSN Dapodik'] ?? '', $tenant, 2, $errors);
                if (trim((string) ($school['Nama Sekolah'] ?? '')) === '') {
                    $errors[] = 'Nama sekolah dari getSekolah kosong; profil tidak dapat diperbarui.';
                }
                foreach (['Nama Sekolah', 'Telepon Sekolah', 'Nama Pimpinan'] as $field) {
                    if (mb_strlen((string) ($school[$field] ?? '')) > 255) {
                        $errors[] = "Field profil sekolah {$field} melebihi batas 255 karakter.";
                    }
                }
                if (mb_strlen((string) ($school['Alamat Sekolah'] ?? '')) > 4000) {
                    $errors[] = 'Alamat sekolah melebihi batas 4.000 karakter.';
                }
                $schoolPreview = [
                    'name' => trim((string) ($school['Nama Sekolah'] ?? '')),
                    'address' => trim((string) ($school['Alamat Sekolah'] ?? '')),
                    'phone' => trim((string) ($school['Telepon Sekolah'] ?? '')),
                    'headmaster_name' => trim((string) ($school['Nama Pimpinan'] ?? '')),
                ];
            }
        }

        $teacherPreview = [];
        $teacherIds = [];
        $linkedTeacherUsers = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'teacher')
            ->whereNotNull('dapodik_ptk_id')
            ->get(['id', 'name', 'dapodik_ptk_id'])
            ->keyBy('dapodik_ptk_id');
        if (in_array('teachers', $datasets, true) && $teacherRows === []) {
            $errors[] = 'Dataset Guru/PTK tidak berisi baris. Periksa endpoint getPTK dan Web Service Dapodik.';
        }
        foreach ($teacherRows as $index => $row) {
            $line = $index + 2;
            $this->validateNpsn($row['NPSN Dapodik'] ?? '', $tenant, $line, $errors);
            $id = trim((string) ($row['ID PTK Dapodik'] ?? ''));
            $name = trim((string) ($row['Nama Guru'] ?? ''));
            if ($id === '' || $name === '' || mb_strlen($id) > 64 || mb_strlen($name) > 255) {
                $errors[] = "CSV guru/PTK baris {$line}: ID atau nama kosong/melebihi batas.";
                continue;
            }
            if (isset($teacherIds[$id])) {
                $errors[] = "CSV guru/PTK baris {$line}: ID PTK Dapodik duplikat.";
                continue;
            }
            $teacherIds[$id] = true;
            $linkedUser = $linkedTeacherUsers->get($id);
            $teacherPreview[] = [
                'id' => $id,
                'name' => $name,
                'user_id' => $linkedUser?->id,
                'linked_name' => $linkedUser?->name,
            ];
        }

        $classIds = [];
        $classCounts = ['new' => 0, 'update' => 0];
        foreach ($classRows as $index => $row) {
            $line = $index + 2;
            $this->validateNpsn($row['NPSN Dapodik'] ?? '', $tenant, $line, $errors);
            $id = trim((string) ($row['ID Rombel Dapodik'] ?? ''));
            $name = trim((string) ($row['Nama Kelompok Kelas'] ?? ''));
            if ($id === '' || $name === '') {
                $errors[] = "CSV rombel baris {$line}: ID rombel atau nama kosong.";
                continue;
            }
            if (isset($classIds[$id])) {
                $errors[] = "CSV rombel baris {$line}: ID rombel duplikat.";
                continue;
            }
            $classIds[$id] = true;
            $classTeacherId = trim((string) ($row['ID Guru Dapodik'] ?? ''));
            if (in_array('teachers', $datasets, true) && $classTeacherId !== '' && ! isset($teacherIds[$classTeacherId])) {
                $errors[] = "CSV rombel baris {$line}: ID guru tidak ditemukan pada dataset Guru/PTK yang dipilih.";
            }
            $existing = $period ? ClassGroup::query()
                ->where('tenant_id', $tenant->id)
                ->where('academic_period_id', $period->id)
                ->where('dapodik_id', $id)
                ->first() : null;
            $classCounts[$existing ? 'update' : 'new']++;
        }

        $studentIds = [];
        $seenNisn = [];
        $seenNis = [];
        $studentCounts = ['new' => 0, 'update' => 0];
        $sample = [];
        foreach ($studentRows as $index => $row) {
            $line = $index + 2;
            $this->validateNpsn($row['NPSN Dapodik'] ?? '', $tenant, $line, $errors);
            $dapodikId = trim((string) ($row['ID Dapodik'] ?? ''));
            $name = trim((string) ($row['Nama Lengkap'] ?? ''));
            $gender = strtoupper(trim((string) ($row['Jenis Kelamin (L/P)'] ?? '')));

            if ($dapodikId === '' || $name === '') {
                $errors[] = "CSV murid baris {$line}: ID Dapodik atau nama kosong.";
                continue;
            }
            if (! in_array($gender, ['L', 'P'], true)) {
                $errors[] = "CSV murid baris {$line}: jenis kelamin harus L atau P.";
                continue;
            }
            if (isset($studentIds[$dapodikId])) {
                $errors[] = "CSV murid baris {$line}: ID Dapodik duplikat.";
                continue;
            }
            $studentIds[$dapodikId] = true;

            $nisn = $this->nullableValue($row['NISN'] ?? null);
            $nis = $this->nullableValue($row['NIS'] ?? null);
            if ($nisn !== null && isset($seenNisn[$nisn])) {
                $errors[] = "CSV murid baris {$line}: NISN duplikat pada berkas.";
            } elseif ($nisn !== null) {
                $seenNisn[$nisn] = true;
            }
            if ($nis !== null && isset($seenNis[$nis])) {
                $errors[] = "CSV murid baris {$line}: NIS duplikat pada berkas.";
            } elseif ($nis !== null) {
                $seenNis[$nis] = true;
            }
            try {
                $existing = $this->resolveStudent($tenant, $dapodikId, $nisn, $nis);
            } catch (RuntimeException $exception) {
                $errors[] = "CSV murid baris {$line}: konflik identitas NIS/NISN.";
                continue;
            }
            $studentCounts[$existing->exists ? 'update' : 'new']++;

            $classDapodikId = trim((string) ($row['ID Rombel Dapodik'] ?? ''));
            if ($classDapodikId !== '' && ! isset($classIds[$classDapodikId])) {
                $existingClass = $period ? ClassGroup::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('academic_period_id', $period->id)
                    ->where('dapodik_id', $classDapodikId)
                    ->exists() : false;
                if (! $existingClass) {
                    $errors[] = "CSV murid baris {$line}: ID rombel tidak ada di CSV rombel atau semester aktif.";
                }
            }

            $birthDate = trim((string) ($row['Tanggal Lahir'] ?? ''));
            if ($birthDate !== '' && ! $this->isIsoDate($birthDate)) {
                $errors[] = "CSV murid baris {$line}: tanggal lahir harus berformat YYYY-MM-DD.";
            }

            if (count($sample) < 12) {
                $sample[] = [
                    'nama' => $name,
                    'status' => $existing->exists ? 'Akan diperbarui' : 'Akan ditambahkan',
                    'rombel' => trim((string) ($row['Kelompok Kelas'] ?? '')),
                ];
            }
        }

        return [
            'class_count' => count($classRows),
            'student_count' => count($studentRows),
            'classes' => $classCounts,
            'students' => $studentCounts,
            'school' => $schoolPreview,
            'teachers' => $teacherPreview,
            'datasets' => $datasets,
            'errors' => array_values(array_unique($errors)),
            'sample' => $sample,
            'period_name' => $period?->name,
        ];
    }

    private function resolveStudent(Tenant $tenant, string $dapodikId, ?string $nisn, ?string $nis): Student
    {
        $query = Student::query()->where('tenant_id', $tenant->id);
        $byDapodik = (clone $query)->where('dapodik_id', $dapodikId)->first();
        $byNisn = $nisn ? (clone $query)->where('nisn', $nisn)->first() : null;
        $byNis = $nis ? (clone $query)->where('nis', $nis)->first() : null;

        foreach ([$byNisn, $byNis] as $legacyMatch) {
            if ($legacyMatch && (! $byDapodik || (int) $legacyMatch->id !== (int) $byDapodik->id)) {
                // NIS/NISN are conflict detectors only; they are never used to auto-merge records.
                throw new RuntimeException('NIS/NISN points to a record other than the exact Dapodik ID match.');
            }
        }

        return $byDapodik ?? new Student();
    }

    private function activePeriod(Tenant $tenant): AcademicPeriod
    {
        $periods = $tenant->academicPeriods()->where('is_active', true)->get();
        if ($periods->count() !== 1) {
            throw new RuntimeException('Exactly one active academic period is required.');
        }

        return $periods->first();
    }

    private function readCsv(string $path, array $requiredHeaders): array
    {
        $stream = Storage::disk('local')->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException('CSV sementara tidak tersedia.');
        }

        try {
            // PowerShell Export-Csv writes a UTF-8 BOM before the opening quote of
            // the first header. Skip it before fgetcsv so the first quoted field is parsed correctly.
            $prefix = fread($stream, 3);
            if ($prefix !== "\xEF\xBB\xBF") {
                rewind($stream);
            }

            $headers = fgetcsv($stream, 0, ',', '"', '\\');
            if (! is_array($headers)) {
                throw new RuntimeException('CSV kosong atau tidak dapat dibaca.');
            }
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($headers[0] ?? ''));
            $headers = array_map(static fn ($header): string => trim((string) $header), $headers);
            $missing = array_diff($requiredHeaders, $headers);
            if ($missing !== []) {
                throw new RuntimeException('Kolom CSV wajib tidak lengkap: ' . implode(', ', $missing));
            }

            $rows = [];
            while (($values = fgetcsv($stream, 0, ',', '"', '\\')) !== false) {
                if ($values === [null] || $values === []) {
                    continue;
                }
                $row = [];
                foreach ($headers as $index => $header) {
                    $row[$header] = trim((string) ($values[$index] ?? ''));
                }
                $rows[] = $row;
                if (count($rows) > self::MAX_ROWS) {
                    throw new RuntimeException('CSV melebihi batas ' . self::MAX_ROWS . ' baris.');
                }
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    private function validateNpsn(string $sourceNpsn, Tenant $tenant, int $line, array &$errors): void
    {
        if ($sourceNpsn === '' || ! hash_equals((string) $tenant->npsn, $sourceNpsn)) {
            $errors[] = "CSV baris {$line}: NPSN sumber tidak cocok dengan tenant yang sedang aktif.";
        }
    }

    private function nullableValue(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function fillWhenPresent(Student $student, string $attribute, ?string $value): void
    {
        $value = $this->nullableValue($value);
        if ($value !== null) {
            $student->{$attribute} = $value;
        }
    }

    private function isIsoDate(string $value): bool
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function pendingImport(Request $request, Tenant $tenant): ?array
    {
        $pending = $request->session()->get($this->sessionKey($tenant));
        if (! is_array($pending) || (int) ($pending['tenant_id'] ?? 0) !== (int) $tenant->id) {
            return null;
        }
        if ((int) ($pending['created_at'] ?? 0) < now()->subMinutes(30)->timestamp) {
            $this->forgetPending($request, $tenant, $pending, 'expired');
            return null;
        }

        return $pending;
    }

    private function assertPendingFiles(array $pending, Tenant $tenant): void
    {
        $prefix = 'dapodik-imports/' . $tenant->id . '/';
        $files = ['class_path' => 'class_hash', 'student_path' => 'student_hash'];
        if (array_key_exists('school_path', $pending)) {
            $files['school_path'] = 'school_hash';
        }
        if (array_key_exists('teacher_path', $pending)) {
            $files['teacher_path'] = 'teacher_hash';
        }
        foreach ($files as $pathKey => $hashKey) {
            $path = (string) ($pending[$pathKey] ?? '');
            if (! Str::startsWith($path, $prefix) || ! Storage::disk('local')->exists($path)) {
                throw new RuntimeException('Temporary upload missing or outside tenant directory.');
            }
            $actualHash = hash('sha256', Storage::disk('local')->get($path));
            if (! hash_equals((string) ($pending[$hashKey] ?? ''), $actualHash)) {
                throw new RuntimeException('Temporary upload changed after preview.');
            }
        }
    }

    private function forgetPending(Request $request, Tenant $tenant, ?array $pending, string $helperStatus = 'cancelled'): void
    {
        if ($pending && isset($pending['directory'])) {
            Storage::disk('local')->deleteDirectory((string) $pending['directory']);
        }
        if ($pending && isset($pending['helper_session_id'])) {
            DapodikImportSession::query()
                ->whereKey($pending['helper_session_id'])
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $request->user()?->id)
                ->whereIn('status', ['uploaded', 'awaiting_helper'])
                ->update(['status' => $helperStatus]);
        }
        $request->session()->forget($this->sessionKey($tenant));
    }

    private function sessionKey(Tenant $tenant): string
    {
        return 'dapodik_import.pending.tenant_' . $tenant->id;
    }
}
