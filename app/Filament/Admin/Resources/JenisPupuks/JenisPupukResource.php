<?php

namespace App\Filament\Admin\Resources\JenisPupuks;

use App\Filament\Admin\Resources\JenisPupuks\Pages\CreateJenisPupuk;
use App\Filament\Admin\Resources\JenisPupuks\Pages\EditJenisPupuk;
use App\Filament\Admin\Resources\JenisPupuks\Pages\ListJenisPupuks;
use App\Models\JenisPupuk;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class JenisPupukResource extends Resource
{
    protected static ?string $model = JenisPupuk::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'Jenis pupuk';

    protected static ?string $pluralModelLabel = 'Jenis pupuk';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->helperText('Dipakai sebagai nama kolom pada file Excel RDKK, misalnya UREA menjadi urea_mt1.'),
            TextInput::make('nama')->required()->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->searchable()->sortable(),
                TextColumn::make('nama')->searchable()->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJenisPupuks::route('/'),
            'create' => CreateJenisPupuk::route('/create'),
            'edit' => EditJenisPupuk::route('/{record}/edit'),
        ];
    }
}
