<?php

namespace App\Filament\App\Resources\Academic\Students;

use App\Filament\App\Resources\Concerns\HasTenantProductAuthorization;

use App\Filament\App\Resources\Academic\Students\Pages\CreateStudent;
use App\Filament\App\Resources\Academic\Students\Pages\EditStudent;
use App\Filament\App\Resources\Academic\Students\Pages\ListStudents;
use App\Filament\App\Resources\Academic\Students\Pages\PortfolioStudent;
use App\Filament\App\Resources\Academic\Students\Schemas\StudentForm;
use App\Filament\App\Resources\Academic\Students\Tables\StudentsTable;
use App\Services\FilamentSelectedTenantAccess;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Academic\Student;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StudentResource extends Resource
{
    use HasTenantProductAuthorization;

    protected static ?string $model = Student::class;
    protected static ?string $tenantOwnershipRelationshipName = 'tenant';
    protected static ?string $recordTitleAttribute = 'full_name';
    protected static ?string $navigationLabel = 'Peserta Didik';
protected static ?string $modelLabel = 'Siswa';
protected static ?string $pluralModelLabel = 'Data Peserta Didik';
protected static ?int $navigationSort = 3;


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return StudentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
            'portfolio' => PortfolioStudent::route('/{record}/portfolio'),
        ];
    }

    public static function canViewAny(): bool
    {
        return app(FilamentSelectedTenantAccess::class)->allows('tenant_admin', 'teacher');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Guru hanya dapat melihat murid di kelas yang diampu pada tenant terpilih.
        if ($user && app(FilamentSelectedTenantAccess::class)->role() === 'teacher') {
            $query->whereHas('classGroup', fn (Builder $classQuery) => $classQuery->where('homeroom_teacher_id', $user->id));
        }

        return $query;
    }
}
