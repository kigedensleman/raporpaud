<?php

namespace App\Filament\App\Resources\Academic\AcademicPeriods;

use App\Filament\App\Resources\Academic\AcademicPeriods\Pages\CreateAcademicPeriod;
use App\Filament\App\Resources\Academic\AcademicPeriods\Pages\EditAcademicPeriod;
use App\Filament\App\Resources\Academic\AcademicPeriods\Pages\ListAcademicPeriods;
use App\Filament\App\Resources\Academic\AcademicPeriods\Schemas\AcademicPeriodForm;
use App\Filament\App\Resources\Academic\AcademicPeriods\Tables\AcademicPeriodsTable;
use App\Models\Academic\AcademicPeriod;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AcademicPeriodResource extends Resource
{
    protected static ?string $model = AcademicPeriod::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationLabel = 'Tahun Ajaran';
protected static ?string $modelLabel = 'Tahun Ajaran';
protected static ?string $pluralModelLabel = 'Tahun Ajaran';
protected static ?int $navigationSort = 1;


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return AcademicPeriodForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AcademicPeriodsTable::configure($table);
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
            'index' => ListAcademicPeriods::route('/'),
            'create' => CreateAcademicPeriod::route('/create'),
            'edit' => EditAcademicPeriod::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
{
    return auth()->user()?->role === 'tenant_admin';
}

}
