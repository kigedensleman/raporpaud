<?php

namespace App\Filament\App\Resources\Teachers;

use App\Filament\App\Resources\Concerns\HasTenantProductAuthorization;

use App\Filament\App\Resources\Teachers\Pages\CreateTeacher;
use App\Filament\App\Resources\Teachers\Pages\EditTeacher;
use App\Filament\App\Resources\Teachers\Pages\ListTeachers;
use App\Filament\App\Resources\Teachers\Schemas\TeacherForm;
use App\Filament\App\Resources\Teachers\Tables\TeachersTable;
use App\Services\FilamentSelectedTenantAccess;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeacherResource extends Resource
{
    use HasTenantProductAuthorization;

    protected static ?string $model = User::class;
    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static ?string $navigationLabel = 'Data Guru';
    protected static ?string $modelLabel = 'Guru';
    protected static ?string $pluralModelLabel = 'Data Guru';
    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function canViewAny(): bool
    {
        return app(FilamentSelectedTenantAccess::class)->allows('tenant_admin');
    }

    public static function getEloquentQuery(): Builder
    {
        // Hanya tampilkan akun guru (jangan tampilkan akun kepala sekolah / super admin)
        return parent::getEloquentQuery()->where('role', 'teacher');
    }

    public static function form(Schema $schema): Schema
    {
        return TeacherForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TeachersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeachers::route('/'),
            'create' => CreateTeacher::route('/create'),
            'edit' => EditTeacher::route('/{record}/edit'),
        ];
    }
}
