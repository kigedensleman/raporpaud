<?php

namespace App\Filament\Resources\Core\Tenants;

use App\Filament\Resources\Core\Tenants\Pages\CreateTenant;
use App\Filament\Resources\Core\Tenants\Pages\EditTenant;
use App\Filament\Resources\Core\Tenants\Pages\ListTenants;
use App\Filament\Resources\Core\Tenants\Schemas\TenantForm;
use App\Filament\Resources\Core\Tenants\Tables\TenantsTable;
use App\Models\Core\Tenant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;
      protected static ?string $navigationLabel = 'Lembaga Penyewa';
    protected static ?string $modelLabel = 'Lembaga';
    protected static ?string $pluralModelLabel = 'Daftar Lembaga';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return TenantForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TenantsTable::configure($table);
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
            'index' => ListTenants::route('/'),
            'create' => CreateTenant::route('/create'),
            'edit' => EditTenant::route('/{record}/edit'),
        ];
    }
}
