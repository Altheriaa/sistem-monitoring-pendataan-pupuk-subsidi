<?php

namespace App\Filament\Admin\Resources\KelompokTanis;

use App\Filament\Admin\Resources\KelompokTanis\Pages\CreateKelompokTani;
use App\Filament\Admin\Resources\KelompokTanis\Pages\EditKelompokTani;
use App\Filament\Admin\Resources\KelompokTanis\Pages\ListKelompokTanis;
use App\Models\KelompokTani;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class KelompokTaniResource extends Resource
{
    protected static ?string $model = KelompokTani::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'Kelompok tani';

    protected static ?string $pluralModelLabel = 'Kelompok tani';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('desa_id')->label('Desa')->relationship('desa', 'nama')->searchable()->preload()->required(),
            TextInput::make('kode')->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('nama')->required()->maxLength(255),
            Select::make('ketua_id')->label('Ketua')->relationship('ketua', 'nama')->searchable()->preload(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->searchable()->sortable(),
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('desa.nama')->label('Desa')->sortable(),
                TextColumn::make('ketua.nama')->label('Ketua'),
            ])
            ->filters([
                SelectFilter::make('desa_id')->label('Desa')->relationship('desa', 'nama'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKelompokTanis::route('/'),
            'create' => CreateKelompokTani::route('/create'),
            'edit' => EditKelompokTani::route('/{record}/edit'),
        ];
    }
}
