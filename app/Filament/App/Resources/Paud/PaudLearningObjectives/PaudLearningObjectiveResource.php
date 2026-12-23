<?php

namespace App\Filament\App\Resources\Paud\PaudLearningObjectives;

use App\Filament\App\Resources\Concerns\HasTenantProductAuthorization;

use App\Filament\App\Resources\Paud\PaudLearningObjectives\Pages\CreatePaudLearningObjective;
use App\Filament\App\Resources\Paud\PaudLearningObjectives\Pages\EditPaudLearningObjective;
use App\Filament\App\Resources\Paud\PaudLearningObjectives\Pages\ListPaudLearningObjectives;
use App\Filament\App\Resources\Paud\PaudLearningObjectives\Schemas\PaudLearningObjectiveForm;
use App\Filament\App\Resources\Paud\PaudLearningObjectives\Tables\PaudLearningObjectivesTable;
use App\Services\FilamentSelectedTenantAccess;
use App\Models\Paud\PaudLearningObjective;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaudLearningObjectiveResource extends Resource
{
    use HasTenantProductAuthorization;

    protected static ?string $model = PaudLearningObjective::class;
    protected static ?string $tenantOwnershipRelationshipName = 'tenant';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'phrase';
        protected static ?string $navigationLabel = 'Indikator Khusus Sekolah';
    protected static ?string $modelLabel = 'Indikator Sekolah';
    protected static ?string $pluralModelLabel = 'Indikator Khusus Sekolah';
    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return app(FilamentSelectedTenantAccess::class)->allows('tenant_admin');
    }


    public static function form(Schema $schema): Schema
    {
        return PaudLearningObjectiveForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaudLearningObjectivesTable::configure($table);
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
            'index' => ListPaudLearningObjectives::route('/'),
            'create' => CreatePaudLearningObjective::route('/create'),
            'edit' => EditPaudLearningObjective::route('/{record}/edit'),
        ];
    }
}
