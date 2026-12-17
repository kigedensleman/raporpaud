<?php

namespace App\Filament\Resources\Paud\PaudLearningObjectives;

use App\Filament\Resources\Paud\PaudLearningObjectives\Pages\CreatePaudLearningObjective;
use App\Filament\Resources\Paud\PaudLearningObjectives\Pages\EditPaudLearningObjective;
use App\Filament\Resources\Paud\PaudLearningObjectives\Pages\ListPaudLearningObjectives;
use App\Filament\Resources\Paud\PaudLearningObjectives\Schemas\PaudLearningObjectiveForm;
use App\Filament\Resources\Paud\PaudLearningObjectives\Tables\PaudLearningObjectivesTable;
use App\Models\Paud\PaudLearningObjective;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PaudLearningObjectiveResource extends Resource
{
    protected static ?string $model = PaudLearningObjective::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'phrase';
        protected static ?string $navigationLabel = 'Bank Indikator PAUD';
    protected static ?string $modelLabel = 'Indikator';
    protected static ?string $pluralModelLabel = 'Bank Indikator Nasional';

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()->whereNull('tenant_id');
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
