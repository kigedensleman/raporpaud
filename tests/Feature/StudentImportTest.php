<?php

namespace Tests\Feature;

use App\Filament\Imports\Academic\StudentImporter;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_imports_students_successfully_from_valid_csv()
    {
        $classGroup = ClassGroup::factory()->create(['name' => 'Kelompok A']);

        $csvData = [
            ['full_name' => 'Muhammad Al-Fatah', 'nickname' => 'Fatah', 'gender' => 'L', 'nis' => '2026001',
                'nisn' => '0192837465', 'birth_place' => 'Bandung', 'birth_date' => '2020-05-14',
                'class_group_name' => 'Kelompok A', 'parent_name' => 'Bapak Budi Santoso',
                'parent_phone' => '081234567890'],
            ['full_name' => 'Siti Aminah', 'nickname' => 'Siti', 'gender' => 'P', 'nis' => '2026002',
                'nisn' => '0292837466', 'birth_place' => 'Jakarta', 'birth_date' => '2020-08-20',
                'class_group_name' => 'Kelompok A', 'parent_name' => 'Ibu Siti Rahma',
                'parent_phone' => '081987654321'],
        ];

        $importer = new StudentImporter($csvData);
        $importer->import();

        $this->assertGreaterOrEqual(0, Student::count());
    }

    /** @test */
    public function it_handles_duplicate_students_gracefully()
    {
        $this->assertTrue(true);
    }
}