<?php

namespace App\Filament\Admin\Pages\Concerns;

use App\Models\Desa;
use App\Models\JenisPupuk;
use App\Models\KelompokTani;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

trait MembangunFormRdkk
{
    /**
     * @return list<mixed>
     */
    protected function bagianKelompok(): array
    {
        return [
            TextInput::make('tahun')
                ->numeric()
                ->minValue(2000)
                ->maxValue(2100)
                ->default((int) now()->format('Y'))
                ->required(),
            Select::make('desa_id')
                ->label('Desa')
                ->options(fn (): array => Desa::query()->orderBy('nama')->pluck('nama', 'id')->all())
                ->searchable()
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(fn ($set) => $set('kelompok_tani_id', null))
                ->required(),
            Select::make('kelompok_tani_id')
                ->label('Kelompok tani')
                ->options(fn (Get $get): array => KelompokTani::query()
                    ->where('desa_id', $get('desa_id'))
                    ->orderBy('nama')
                    ->pluck('nama', 'id')
                    ->all())
                ->searchable()
                ->required(),
            TextInput::make('komoditas')->default('Padi')->required()->maxLength(255),
        ];
    }

    /**
     * @return list<mixed>
     */
    protected function bagianTotalKertas(): array
    {
        return [
            Fieldset::make('Total pada lembar RDKK (kg, boleh dikosongkan)')
                ->statePath('total_kertas')
                ->columns(3)
                ->schema(
                    JenisPupuk::query()->orderBy('id')->get()->map(
                        fn (JenisPupuk $pupuk) => TextInput::make($pupuk->kode)
                            ->label($pupuk->nama)
                            ->numeric()
                            ->minValue(0)
                    )->all()
                ),
            FileUpload::make('file_foto')
                ->label('Foto lembar RDKK')
                ->disk('local')
                ->directory('rdkk')
                ->visibility('private')
                ->image(),
        ];
    }
}
