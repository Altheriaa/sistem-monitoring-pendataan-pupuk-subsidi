<?php

namespace App\Filament\Admin\Resources\Petanis;

use App\Filament\Admin\Resources\Petanis\Pages\CreatePetani;
use App\Filament\Admin\Resources\Petanis\Pages\EditPetani;
use App\Filament\Admin\Resources\Petanis\Pages\ListPetanis;
use App\Models\Petani;
use BackedEnum;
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

class PetaniResource extends Resource
{
    protected static ?string $model = Petani::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'Petani';

    protected static ?string $pluralModelLabel = 'Petani';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nik')
                ->label('NIK')
                ->required()
                ->length(16)
                ->rule('digits:16')
                ->unique(ignoreRecord: true),
            TextInput::make('nama')->required()->maxLength(255),
            Select::make('desa_id')->label('Desa')->relationship('desa', 'nama')->searchable()->preload()->required(),
            TextInput::make('no_hp')->label('No. HP')->tel()->maxLength(20),
            Select::make('status')
                ->options(['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'])
                ->default('aktif')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->formatStateUsing(fn (string $state): string => substr($state, 0, 4).'********'.substr($state, -4)),
                TextColumn::make('desa.nama')->label('Desa')->sortable(),
                TextColumn::make('no_hp')->label('No. HP'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'aktif' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('desa_id')->label('Desa')->relationship('desa', 'nama'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPetanis::route('/'),
            'create' => CreatePetani::route('/create'),
            'edit' => EditPetani::route('/{record}/edit'),
        ];
    }
}
