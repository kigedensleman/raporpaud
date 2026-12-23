<?php

namespace App\Filament\App\Resources\Paud\PaudReports;

use App\Filament\App\Resources\Concerns\HasTenantProductAuthorization;

use App\Filament\App\Resources\Paud\PaudReports\Pages\CreatePaudReport;
use App\Filament\App\Resources\Paud\PaudReports\Pages\EditPaudReport;
use App\Filament\App\Resources\Paud\PaudReports\Pages\ListPaudReports;
use App\Filament\App\Resources\Paud\PaudReports\Schemas\PaudReportForm;
use App\Filament\App\Resources\Paud\PaudReports\Tables\PaudReportsTable;
use App\Services\FilamentSelectedTenantAccess;
use App\Models\Paud\PaudReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaudReportResource extends Resource
{
    use HasTenantProductAuthorization;

    protected static ?string $model = PaudReport::class;
    protected static ?string $tenantOwnershipRelationshipName = 'tenant';
        protected static ?string $navigationLabel = 'Rapor PAUD';
    protected static ?string $modelLabel = 'Rapor Anak';
    protected static ?string $pluralModelLabel = 'Data Rapor PAUD';
    protected static ?int $navigationSort = 4;


    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return PaudReportForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PaudReportsTable::configure($table);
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
            'index' => ListPaudReports::route('/'),
            'create' => CreatePaudReport::route('/create'),
            'edit' => EditPaudReport::route('/{record}/edit'),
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

        if ($user && app(FilamentSelectedTenantAccess::class)->role() === 'teacher') {
            $query->whereHas('student.classGroup', fn (Builder $classQuery) => $classQuery->where('homeroom_teacher_id', $user->id));
        }

        return $query;
    }
}
