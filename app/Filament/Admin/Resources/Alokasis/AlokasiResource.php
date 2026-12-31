<?php

namespace App\Filament\Admin\Resources\Alokasis;

use App\Filament\Admin\Resources\Alokasis\Pages\ListAlokasi;
use App\Models\Alokasi;
use App\Models\KelompokTani;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AlokasiResource extends Resource
{
    protected static ?string $model = Alokasi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'RDKK dan Alokasi';

    protected static ?string $modelLabel = 'Alokasi resmi';

    protected static ?string $pluralModelLabel = 'Alokasi resmi';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['rdkk.keanggotaan.petani', 'rdkk.keanggotaan.kelompokTani', 'jenisPupuk'])
                ->withSum(['penebusan as terpakai' => fn ($q) => $q->where('status', '!=', 'dibatalkan')], 'jumlah_kg'))
            ->columns([
                TextColumn::make('rdkk.keanggotaan.petani.nama')->label('Petani')->searchable(),
                TextColumn::make('rdkk.keanggotaan.tahun')->label('Tahun'),
                TextColumn::make('jenisPupuk.nama')->label('Pupuk'),
                TextColumn::make('musim_tanam')->label('MT'),
                TextColumn::make('kebutuhan_kg')->label('Kebutuhan (kg)')->numeric(),
                TextInputColumn::make('alokasi_kg')
                    ->label('Alokasi resmi (kg)')
                    ->type('number')
                    ->rules(fn (Alokasi $record): array => [
                        'nullable',
                        'integer',
                        'min:0',
                        fn (string $attribute, mixed $value, \Closure $fail) => filled($value) && (int) $value < $record->terpakaiKg()
                            ? $fail("Tidak boleh kurang dari yang sudah ditebus ({$record->terpakaiKg()} kg).")
                            : null,
                    ])
                    ->updateStateUsing(function (Alokasi $record, mixed $state): mixed {
                        $record->update(['alokasi_kg' => filled($state) ? (int) $state : null]);

                        return $state;
                    }),
                TextColumn::make('terpakai')->label('Terpakai (kg)')->numeric()->default(0),
            ])
            ->filters([
                Filter::make('periode')
                    ->schema([
                        TextInput::make('tahun')->numeric()->default((int) now()->format('Y')),
                        Select::make('kelompok_tani_id')
                            ->label('Kelompok tani')
                            ->options(fn (): array => KelompokTani::query()->orderBy('nama')->pluck('nama', 'id')->all())
                            ->searchable(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['tahun'] ?? null, fn (Builder $q, $tahun) => $q->whereHas('rdkk.keanggotaan', fn (Builder $k) => $k->where('tahun', $tahun)))
                        ->when($data['kelompok_tani_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('rdkk.keanggotaan', fn (Builder $k) => $k->where('kelompok_tani_id', $id)))),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAlokasi::route('/'),
        ];
    }
}
