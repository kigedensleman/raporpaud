<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('raporpaud:secure-report-photos {--apply : Copy referenced report photos from the public disk to the private local disk} {--purge-public : Delete the public copy only after verifying its private copy}', function () {
    if ($this->option('purge-public') && ! $this->option('apply')) {
        $this->error('Gunakan --purge-public hanya bersama --apply.');

        return 1;
    }

    if ($this->option('purge-public') && ! $this->confirm('Ini akan menghapus hanya file foto rapor yang direferensikan dari disk public setelah salinan privat terverifikasi. Pastikan file memang boleh dihapus; proses ini tidak membuat backup. Lanjutkan?')) {
        $this->warn('Tidak ada file public yang dihapus.');

        return 1;
    }

    $fields = [
        'religion_moral_photos',
        'identity_photos',
        'literacy_steam_photos',
        'habits_photos',
        'p5_photos',
    ];
    $counts = ['seen' => 0, 'copied' => 0, 'already_private' => 0, 'purged' => 0, 'missing' => 0, 'skipped' => 0, 'failed' => 0];
    $apply = (bool) $this->option('apply');
    $purgePublic = (bool) $this->option('purge-public');

    if (! $apply) {
        $this->info('Mode dry-run: tidak ada file yang disalin atau dihapus. Tambahkan --apply untuk menyalin.');
    }

    \App\Models\Paud\PaudReport::query()
        ->select(['id', 'tenant_id', ...$fields])
        ->chunkById(100, function ($reports) use ($fields, &$counts, $apply, $purgePublic): void {
            foreach ($reports as $report) {
                foreach ($fields as $field) {
                    $paths = $report->{$field} ?? [];
                    if (is_string($paths)) {
                        $paths = json_decode($paths, true) ?: [];
                    }
                    if (! is_array($paths)) {
                        continue;
                    }

                    foreach ($paths as $path) {
                        if (! is_string($path)
                            || ! \Illuminate\Support\Str::startsWith($path, 'tenants/' . $report->tenant_id . '/rapor/')
                            || \Illuminate\Support\Str::contains($path, '..') || str_contains($path, chr(92))
                            || preg_match('#^https?://#i', $path)) {
                            $counts['skipped']++;
                            continue;
                        }

                        $counts['seen']++;
                        $public = \Illuminate\Support\Facades\Storage::disk('public');
                        $private = \Illuminate\Support\Facades\Storage::disk('local');

                        try {
                            if (! $public->exists($path) && ! $private->exists($path)) {
                                $counts['missing']++;
                                $this->warn("Tidak ditemukan: {$path}");
                                continue;
                            }

                            $wasPrivate = $private->exists($path);
                            if (! $wasPrivate) {
                                if (! $apply) {
                                    $this->line("Perlu disalin: {$path}");
                                    continue;
                                }

                                $contents = $public->get($path);
                                if (! $private->put($path, $contents)) {
                                    $counts['failed']++;
                                    $this->error("Gagal menulis salinan privat: {$path}");
                                    continue;
                                }
                                unset($contents);
                            }

                            if ($public->exists($path)) {
                                $publicHash = hash('sha256', $public->get($path));
                                $privateHash = hash('sha256', $private->get($path));
                                if (! hash_equals($publicHash, $privateHash)) {
                                    $counts['failed']++;
                                    $this->error("Hash berbeda; salinan public dipertahankan: {$path}");
                                    continue;
                                }
                            }

                            if ($wasPrivate) {
                                $counts['already_private']++;
                            } else {
                                $counts['copied']++;
                            }

                            if ($purgePublic && $public->exists($path)) {
                                if ($public->delete($path)) {
                                    $counts['purged']++;
                                } else {
                                    $counts['failed']++;
                                    $this->error("Tidak dapat menghapus salinan public: {$path}");
                                }
                            }
                        } catch (\Throwable) {
                            $counts['failed']++;
                            $this->error("Gagal memproses file: {$path}");
                        }
                    }
                }
            }
        });

    $this->newLine();
    $this->table(['Status', 'Jumlah'], [
        ['Foto direferensikan', $counts['seen']],
        ['Disalin ke privat', $counts['copied']],
        ['Sudah ada di privat', $counts['already_private']],
        ['Salinan public dihapus', $counts['purged']],
        ['File tidak ditemukan', $counts['missing']],
        ['Path dilewati', $counts['skipped']],
        ['Gagal', $counts['failed']],
    ]);

    if ($counts['failed'] > 0 || $counts['missing'] > 0) {
        $this->warn('Periksa hasil sebelum menampilkan foto ke orang tua.');
    }

    return ($counts['failed'] > 0 || $counts['missing'] > 0) ? 1 : 0;
})->purpose('Salin foto rapor ke disk privat; dry-run secara default dan purge hanya dengan opsi eksplisit serta konfirmasi.');

Artisan::command('raporpaud:secure-student-photos {--apply : Copy referenced student photos from the public disk to the private local disk} {--purge-public : Delete public copies only after checksum verification}', function () {
    if ($this->option('purge-public') && ! $this->option('apply')) {
        $this->error('Gunakan --purge-public hanya bersama --apply.');

        return 1;
    }

    if ($this->option('purge-public') && ! $this->confirm('Ini akan menghapus hanya foto profil murid yang direferensikan dari disk public setelah salinan privat terverifikasi. Pastikan file memang boleh dihapus; proses ini tidak membuat backup. Lanjutkan?')) {
        $this->warn('Tidak ada foto public yang dihapus.');

        return 1;
    }

    $counts = ['seen' => 0, 'copied' => 0, 'already_private' => 0, 'purged' => 0, 'missing' => 0, 'skipped' => 0, 'failed' => 0];
    $apply = (bool) $this->option('apply');
    $purgePublic = (bool) $this->option('purge-public');

    if (! $apply) {
        $this->info('Mode dry-run: tidak ada file yang disalin atau dihapus. Tambahkan --apply untuk menyalin.');
    }

    \App\Models\Academic\Student::query()
        ->select(['id', 'photo_path'])
        ->whereNotNull('photo_path')
        ->chunkById(100, function ($students) use (&$counts, $apply, $purgePublic): void {
            foreach ($students as $student) {
                $path = $student->photo_path;
                if (! is_string($path)
                    || ! \Illuminate\Support\Str::startsWith($path, 'students/photos/')
                    || \Illuminate\Support\Str::contains($path, '..')
                    || str_contains($path, chr(92))
                    || preg_match('#^https?://#i', $path)) {
                    $counts['skipped']++;
                    continue;
                }

                $counts['seen']++;
                $public = \Illuminate\Support\Facades\Storage::disk('public');
                $private = \Illuminate\Support\Facades\Storage::disk('local');

                try {
                    if (! $public->exists($path) && ! $private->exists($path)) {
                        $counts['missing']++;
                        $this->warn("Tidak ditemukan: {$path}");
                        continue;
                    }

                    $wasPrivate = $private->exists($path);
                    if (! $wasPrivate) {
                        if (! $apply) {
                            $this->line("Perlu disalin: {$path}");
                            continue;
                        }

                        $contents = $public->get($path);
                        if (! $private->put($path, $contents)) {
                            $counts['failed']++;
                            $this->error("Gagal menulis salinan privat: {$path}");
                            continue;
                        }
                        unset($contents);
                    }

                    if ($public->exists($path)) {
                        $publicHash = hash('sha256', $public->get($path));
                        $privateHash = hash('sha256', $private->get($path));
                        if (! hash_equals($publicHash, $privateHash)) {
                            $counts['failed']++;
                            $this->error("Hash berbeda; salinan public dipertahankan: {$path}");
                            continue;
                        }
                    }

                    if ($wasPrivate) {
                        $counts['already_private']++;
                    } else {
                        $counts['copied']++;
                    }

                    if ($purgePublic && $public->exists($path)) {
                        if ($public->delete($path)) {
                            $counts['purged']++;
                        } else {
                            $counts['failed']++;
                            $this->error("Tidak dapat menghapus salinan public: {$path}");
                        }
                    }
                } catch (\Throwable) {
                    $counts['failed']++;
                    $this->error("Gagal memproses file: {$path}");
                }
            }
        });

    $this->newLine();
    $this->table(['Status', 'Jumlah'], [
        ['Foto profil direferensikan', $counts['seen']],
        ['Disalin ke privat', $counts['copied']],
        ['Sudah ada di privat', $counts['already_private']],
        ['Salinan public dihapus', $counts['purged']],
        ['File tidak ditemukan', $counts['missing']],
        ['Path dilewati', $counts['skipped']],
        ['Gagal', $counts['failed']],
    ]);

    if ($counts['failed'] > 0 || $counts['missing'] > 0) {
        $this->warn('Periksa hasil sebelum menyunting profil atau membersihkan file public.');
    }

    return ($counts['failed'] > 0 || $counts['missing'] > 0) ? 1 : 0;
})->purpose('Salin foto profil murid ke disk privat; dry-run secara default dan purge hanya dengan opsi eksplisit serta konfirmasi.');
