<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Academic\DapodikImportSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class DapodikHelperUploadController extends Controller
{
    private const MAX_FILE_KB = 10240;

    public function __invoke(Request $request, string $sessionId): JsonResponse
    {
        $secret = $request->bearerToken();
        abort_unless(is_string($secret) && preg_match('/^[a-f0-9]{64}$/i', $secret), 401, 'Tiket helper tidak valid.');

        $validated = $request->validate([
            'class_csv' => ['required', 'file', 'max:' . self::MAX_FILE_KB],
            'student_csv' => ['nullable', 'file', 'max:' . self::MAX_FILE_KB],
            'school_csv' => ['nullable', 'file', 'max:' . self::MAX_FILE_KB],
            'teacher_csv' => ['nullable', 'file', 'max:' . self::MAX_FILE_KB],
        ]);

        $disk = Storage::disk('local');
        $directory = null;
        try {
            $session = DB::transaction(function () use ($request, $sessionId, $secret, $validated, $disk, &$directory): DapodikImportSession {
                $session = DapodikImportSession::query()->whereKey($sessionId)->lockForUpdate()->first();
                abort_unless($session, 404, 'Sesi impor tidak ditemukan.');

                if ($session->expires_at->isPast()) {
                    abort(410, 'Tiket impor telah kedaluwarsa. Mulai sesi baru dari /app.');
                }

                abort_unless($session->status === 'awaiting_helper', 409, 'Tiket impor sudah pernah digunakan atau tidak aktif.');
                abort_unless(hash_equals($session->secret_hash, hash('sha256', $secret)), 403, 'Tiket helper tidak cocok.');

                $datasets = $session->datasets ?? [];
                foreach ([
                    'students' => 'student_csv',
                    'school' => 'school_csv',
                    'teachers' => 'teacher_csv',
                ] as $dataset => $field) {
                    if (in_array($dataset, $datasets, true) && ! isset($validated[$field])) {
                        throw ValidationException::withMessages([
                            $field => 'Berkas untuk dataset yang dipilih wajib dikirim helper.',
                        ]);
                    }
                }

                $tenant = $session->tenant;
                abort_unless($tenant && hash_equals((string) $tenant->npsn, (string) $session->npsn), 409, 'NPSN sesi tidak lagi cocok dengan tenant.');
                app(\App\Services\TenantProductAccess::class)->abortUnlessCanEdit($tenant);

                $directory = 'dapodik-imports/' . $session->tenant_id . '/' . $session->id;
                $fileDefinitions = [
                    'class_csv' => ['class-groups.csv', 'NPSN Dapodik,ID Rombel Dapodik,Nama Kelompok Kelas,Tingkat,Semester ID,ID Guru Dapodik'],
                    'student_csv' => ['students.csv', 'NPSN Dapodik,ID Dapodik,ID Rombel Dapodik,Nama Lengkap,Jenis Kelamin (L/P),NIS,NISN,Tempat Lahir,Tanggal Lahir,Kelompok Kelas'],
                    'school_csv' => ['school-profile.csv', 'NPSN Dapodik,Nama Sekolah,Alamat Sekolah,Telepon Sekolah,Nama Pimpinan'],
                    'teacher_csv' => ['teachers.csv', 'NPSN Dapodik,ID PTK Dapodik,Nama Guru'],
                ];
                $stored = [];
                foreach ($fileDefinitions as $field => [$fileName, $headers]) {
                    $path = $directory . '/' . $fileName;
                    if (isset($validated[$field])) {
                        $path = $validated[$field]->storeAs($directory, $fileName, 'local');
                    } else {
                        $emptyCsv = "\xEF\xBB\xBF" . $headers . "\n";
                        if (! $disk->put($path, $emptyCsv)) {
                            throw new HttpException(500, 'Berkas CSV kosong gagal disimpan privat.');
                        }
                    }
                    if (! $path) {
                        throw new HttpException(500, 'Berkas CSV gagal disimpan privat.');
                    }
                    $stored[$field] = $path;
                }

                $session->update([
                    'class_csv_path' => $stored['class_csv'],
                    'student_csv_path' => $stored['student_csv'],
                    'school_csv_path' => $stored['school_csv'],
                    'teacher_csv_path' => $stored['teacher_csv'],
                    'class_sha256' => hash('sha256', $disk->get($stored['class_csv'])),
                    'student_sha256' => hash('sha256', $disk->get($stored['student_csv'])),
                    'school_sha256' => hash('sha256', $disk->get($stored['school_csv'])),
                    'teacher_sha256' => hash('sha256', $disk->get($stored['teacher_csv'])),
                    'status' => 'uploaded',
                    'uploaded_at' => now(),
                ]);

                return $session->fresh(['tenant']);
            });
        } catch (Throwable $exception) {
            if ($directory) {
                $disk->deleteDirectory($directory);
            }
            throw $exception;
        }

        $tenant = $session->tenant;

        return response()->json([
            'status' => 'uploaded',
            'preview_url' => route('app.dapodik-import', [
                'tenant' => $tenant->slug,
                'helper_session' => $session->id,
            ]),
        ], 202)->header('Cache-Control', 'no-store, private');
    }
}
