<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Pages;

use App\Filament\App\Resources\Paud\PaudReports\PaudReportResource;
use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use App\Models\Paud\PaudReport;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPaudReports extends ListRecords
{
    protected static string $resource = PaudReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('batch_create_reports')
                ->visible(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant())
                ->label('Siapkan Rapor Sekelas')
                ->color('info')
                ->modalHeading('Buat Draf Rapor Otomatis untuk Satu Kelas')
                ->modalDescription('Sistem akan membuatkan draf rapor kosong untuk seluruh siswa aktif di kelas yang dipilih. Siswa yang sudah memiliki rapor pada semester ini otomatis dilewati.')
                ->modalSubmitActionLabel('Buat Draf Sekarang')
                ->form([
                    Select::make('academic_period_id')
                        ->label('Tahun Ajaran & Semester')
                        ->options(function () {
                            return AcademicPeriod::where('tenant_id', Filament::getTenant()->id)
                                ->get()
                                ->mapWithKeys(fn ($p) => [$p->id => "{$p->academic_year} - {$p->name}"]);
                        })
                        ->default(fn () => AcademicPeriod::where('tenant_id', Filament::getTenant()->id)->where('is_active', true)->value('id'))
                        ->required(),

                    Select::make('class_group_id')
                        ->label('Pilih Kelompok Kelas')
                        ->options(function () {
                            $user = auth()->user();
                            $query = ClassGroup::where('tenant_id', Filament::getTenant()->id);

                            // Jika guru kelas, hanya tampilkan kelas yang dia ampu
                            if ($user && app(FilamentSelectedTenantAccess::class)->role() === 'teacher') {
                                $query->where('homeroom_teacher_id', $user->id);
                            }

                            return $query->pluck('name', 'id');
                        })
                        ->required(),
                ])
                ->action(function (array $data) {
                    $tenant = app(FilamentSelectedTenantAccess::class)->tenant();
                    app(\App\Services\TenantProductAccess::class)->abortUnlessCanEdit($tenant);
                    abort_unless($tenant && app(FilamentSelectedTenantAccess::class)->allows('tenant_admin', 'teacher'), 403);

                    $tenantId = (int) $tenant->id;
                    $period = AcademicPeriod::query()->where('tenant_id', $tenantId)->findOrFail($data['academic_period_id']);
                    $classGroup = ClassGroup::query()->where('tenant_id', $tenantId)->findOrFail($data['class_group_id']);
                    if (app(FilamentSelectedTenantAccess::class)->role() === 'teacher') {
                        abort_unless((int) $classGroup->homeroom_teacher_id === (int) auth()->id(), 403);
                    }

                    $students = Student::where('tenant_id', $tenantId)
                        ->where('class_group_id', $classGroup->id)
                        ->where('status', 'active')
                        ->get();

                    if ($students->isEmpty()) {
                        Notification::make()
                            ->title('Tidak ada siswa aktif di kelas tersebut.')
                            ->warning()
                            ->send();
                        return;
                    }

                    $createdCount = 0;
                    foreach ($students as $student) {
                        $report = PaudReport::firstOrCreate(
                            [
                                'tenant_id' => $tenantId,
                                'academic_period_id' => $period->id,
                                'student_id' => $student->id,
                            ],
                            [
                                'status' => 'draft',
                            ]
                        );

                        if ($report->wasRecentlyCreated) {
                            $createdCount++;
                        }
                    }

                    Notification::make()
                        ->title("Selesai! {$createdCount} draf rapor baru berhasil dibuat.")
                        ->body('Silakan klik Edit pada masing-masing nama anak untuk mengisi narasi dan foto kegiatan.')
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('Buat Rapor Satuan'),
        ];
    }
}
