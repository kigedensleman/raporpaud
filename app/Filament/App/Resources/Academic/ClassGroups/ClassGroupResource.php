<?php

namespace App\Filament\App\Resources\Academic\ClassGroups;

use App\Filament\App\Resources\Concerns\HasTenantProductAuthorization;

use App\Filament\App\Resources\Academic\ClassGroups\Pages\CreateClassGroup;
use App\Filament\App\Resources\Academic\ClassGroups\Pages\EditClassGroup;
use App\Filament\App\Resources\Academic\ClassGroups\Pages\ListClassGroups;
use App\Filament\App\Resources\Academic\ClassGroups\Schemas\ClassGroupForm;
use App\Filament\App\Resources\Academic\ClassGroups\Tables\ClassGroupsTable;
use App\Services\FilamentSelectedTenantAccess;
use App\Models\Academic\ClassGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClassGroupResource extends Resource
{
    use HasTenantProductAuthorization;

    protected static ?string $model = ClassGroup::class;
    protected static ?string $tenantOwnershipRelationshipName = 'tenant';
    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Kelompok Kelas';
    protected static ?string $modelLabel = 'Kelompok Kelas';
    protected static ?string $pluralModelLabel = 'Kelompok Kelas';
    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Jika yang login adalah Guru Kelas, hanya tampilkan rombel kelas yang dia ampu
        if ($user && app(FilamentSelectedTenantAccess::class)->role() === 'teacher') {
            $query->where('homeroom_teacher_id', $user->id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return ClassGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassGroupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassGroups::route('/'),
            'create' => CreateClassGroup::route('/create'),
            'edit' => EditClassGroup::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
{
    return app(FilamentSelectedTenantAccess::class)->allows('tenant_admin');
}

}
