<?php

namespace App\Filament\Imports\Academic;

use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Facades\Filament;

class StudentImporter extends Importer
{
    protected static ?string $model = Student::class;

        public static function getColumns(): array
    {
        return [
            ImportColumn::make('full_name')
                ->label('Nama Lengkap')
                ->exampleHeader('Nama Lengkap')
                ->guess(['Nama Lengkap', 'Nama Siswa', 'Nama'])
                ->requiredMapping()
                ->rules(['required', 'max:255'])
                ->example('Muhammad Al-Fatih'),

            ImportColumn::make('nickname')
                ->label('Nama Panggilan')
                ->exampleHeader('Nama Panggilan')
                ->guess(['Nama Panggilan', 'Panggilan'])
                ->rules(['nullable', 'max:100'])
                ->example('Fatih'),

            ImportColumn::make('gender')
                ->label('Jenis Kelamin (L/P)')
                ->exampleHeader('Jenis Kelamin (L/P)')
                ->guess(['Jenis Kelamin', 'Jenis Kelamin (L/P)', 'JK', 'L/P'])
                ->requiredMapping()
                ->rules(['required', 'in:L,P,l,p'])
                ->castStateUsing(fn (?string $state): ?string => $state ? strtoupper(trim($state)) : null)
                ->example('L'),

            ImportColumn::make('nis')
                ->label('NIS')
                ->exampleHeader('NIS')
                ->guess(['NIS', 'Nomor Induk'])
                ->rules(['nullable', 'max:50'])
                ->example('2026001'),

            ImportColumn::make('nisn')
                ->label('NISN')
                ->exampleHeader('NISN')
                ->guess(['NISN'])
                ->rules(['nullable', 'max:50'])
                ->example('0192837465'),

            ImportColumn::make('birth_place')
                ->label('Tempat Lahir')
                ->exampleHeader('Tempat Lahir')
                ->guess(['Tempat Lahir'])
                ->rules(['nullable', 'max:100'])
                ->example('Indramayu'),

            ImportColumn::make('birth_date')
                ->label('Tanggal Lahir (YYYY-MM-DD)')
                ->exampleHeader('Tanggal Lahir')
                ->guess(['Tanggal Lahir', 'Tgl Lahir'])
                ->rules(['nullable', 'date'])
                ->example('2020-05-14'),

            ImportColumn::make('class_group_name')
                ->label('Nama Kelompok Kelas')
                ->exampleHeader('Kelompok Kelas')
                ->guess(['Kelompok Kelas', 'Nama Kelompok Kelas', 'Kelas', 'Rombel'])
                ->fillRecordUsing(fn () => null)
                ->example('Kelompok B'),

            ImportColumn::make('parent_name')
                ->label('Nama Orang Tua')
                ->exampleHeader('Nama Orang Tua')
                ->guess(['Nama Orang Tua', 'Orang Tua', 'Nama Wali'])
                ->rules(['nullable', 'max:255'])
                ->example('Bapak Budi Santoso'),

            ImportColumn::make('parent_phone')
                ->label('No WA Orang Tua')
                ->exampleHeader('No WA Orang Tua')
                ->guess(['No WA Orang Tua', 'No HP', 'WhatsApp'])
                ->rules(['nullable', 'max:30'])
                ->example('081234567890'),
        ];
    }

    public function resolveRecord(): ?Student
    {
        $tenantId = Filament::getTenant()->id;

        // Cari kelompok kelas berdasarkan nama di dalam PAUD ini
        $classGroupId = null;
        if (! empty($this->data['class_group_name'])) {
            $classGroup = ClassGroup::where('tenant_id', $tenantId)
                ->where('name', 'like', '%' . trim($this->data['class_group_name']) . '%')
                ->first();
            $classGroupId = $classGroup?->id;
        }

        // Cek jika NISN atau Nama Lengkap sudah ada agar tidak duplikat
        $student = Student::firstOrNew([
            'tenant_id' => $tenantId,
            'full_name' => trim($this->data['full_name']),
        ]);

        $student->tenant_id = $tenantId;
        if ($classGroupId) {
            $student->class_group_id = $classGroupId;
        }
        $student->status = 'active';

        return $student;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import data peserta didik selesai: ' . number_format($import->successful_rows) . ' siswa berhasil disimpan.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal diimpor.';
        }

        return $body;
    }
}
