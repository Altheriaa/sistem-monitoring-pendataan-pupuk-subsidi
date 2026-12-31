<?php

namespace App\Filament\Petani\Resources\PengajuanSayas;

use App\Enums\StatusPengajuan;
use App\Filament\Petani\Resources\PengajuanSayas\Pages\CreatePengajuanSaya;
use App\Filament\Petani\Resources\PengajuanSayas\Pages\ListPengajuanSayas;
use App\Models\JenisPupuk;
use App\Models\KelompokTani;
use App\Models\Pengajuan;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PengajuanSayaResource extends Resource
{
    protected static ?string $model = Pengajuan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?string $modelLabel = 'Pengajuan';

    protected static ?string $pluralModelLabel = 'Pengajuan saya';

    protected static ?string $slug = 'pengajuan';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('petani_id', auth()->user()?->petani_id)
            ->with(['kelompokTani', 'verifikasi']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('jenis')
                ->options(['kelompok' => 'Masuk kelompok tani', 'kuota' => 'Pengajuan kuota pupuk'])
                ->required()
                ->live(),
            TextInput::make('tahun')->numeric()->default((int) now()->format('Y'))->required(),
            Select::make('kelompok_tani_id')
                ->label('Kelompok tani')
                ->options(fn (): array => KelompokTani::query()->orderBy('nama')->pluck('nama', 'id')->all())
                ->searchable()
                ->required(fn (Get $get): bool => $get('jenis') === 'kelompok'),
            TextInput::make('komoditas')->default('Padi')->visible(fn (Get $get): bool => $get('jenis') === 'kuota')->required(fn (Get $get): bool => $get('jenis') === 'kuota'),
            TextInput::make('luas_ha')->label('Luas lahan (ha)')->numeric()->step(0.001)->visible(fn (Get $get): bool => $get('jenis') === 'kuota')->required(fn (Get $get): bool => $get('jenis') === 'kuota'),
            Repeater::make('kebutuhan')
                ->label('Kebutuhan pupuk')
                ->visible(fn (Get $get): bool => $get('jenis') === 'kuota')
                ->schema([
                    Select::make('jenis_pupuk_id')->label('Pupuk')->options(fn (): array => JenisPupuk::query()->pluck('nama', 'id')->all())->required(),
                    TextInput::make('kg')->label('Jumlah (kg)')->numeric()->minValue(1)->required(),
                ])
                ->columns(2),
            Textarea::make('catatan')->visible(fn (Get $get): bool => $get('jenis') === 'kuota'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Tanggal')->date('d M Y'),
                TextColumn::make('jenis')->badge(),
                TextColumn::make('kelompokTani.nama')->label('Kelompok'),
                TextColumn::make('tahun'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (StatusPengajuan $state): string => $state->label())
                    ->color(fn (StatusPengajuan $state): string => $state->color()),
                TextColumn::make('catatan')->label('Catatan verifikasi')
                    ->state(fn (Pengajuan $record): ?string => $record->verifikasi->last()?->catatan)->wrap(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPengajuanSayas::route('/'),
            'create' => CreatePengajuanSaya::route('/create'),
        ];
    }
}
