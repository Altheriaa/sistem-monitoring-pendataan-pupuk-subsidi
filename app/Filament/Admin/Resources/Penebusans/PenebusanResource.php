<?php

namespace App\Filament\Admin\Resources\Penebusans;

use App\Enums\JenisStatusPenebusan;
use App\Filament\Admin\Resources\Penebusans\Pages\CreatePenebusan;
use App\Filament\Admin\Resources\Penebusans\Pages\ListPenebusans;
use App\Models\Alokasi;
use App\Models\Penebusan;
use App\Models\Petani;
use App\Services\PenebusanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class PenebusanResource extends Resource
{
    protected static ?string $model = Penebusan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Penebusan';

    protected static ?string $modelLabel = 'Penebusan';

    protected static ?string $pluralModelLabel = 'Penebusan';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('petani_id')
                ->label('Petani')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => Petani::query()
                    ->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"))
                    ->limit(20)
                    ->get()
                    ->mapWithKeys(fn ($p) => [$p->id => "{$p->nama} ({$p->nikTersamar()})"])
                    ->all())
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(fn ($set) => $set('alokasi_id', null))
                ->required(),
            Select::make('alokasi_id')
                ->label('Alokasi (pupuk, MT)')
                ->options(fn (Get $get): array => Alokasi::query()
                    ->whereNotNull('alokasi_kg')
                    ->whereHas('rdkk.keanggotaan', fn (Builder $q) => $q->where('petani_id', $get('petani_id')))
                    ->with(['jenisPupuk', 'rdkk.keanggotaan'])
                    ->withSum(['penebusan as terpakai' => fn ($q) => $q->where('status', '!=', 'dibatalkan')], 'jumlah_kg')
                    ->get()
                    ->mapWithKeys(fn (Alokasi $a) => [
                        $a->id => "{$a->rdkk->keanggotaan->tahun} · {$a->jenisPupuk->nama} MT{$a->musim_tanam} · sisa ".($a->alokasi_kg - (int) $a->terpakai).' kg',
                    ])
                    ->all())
                ->required(),
            DatePicker::make('tanggal_tebus')->label('Tanggal tebus')->default(now())->required(),
            TextInput::make('jumlah_kg')->label('Jumlah (kg)')->numeric()->minValue(1)->required(),
            TextInput::make('no_bukti')->label('Nomor bukti (i-Pubers)')->maxLength(255),
            FileUpload::make('foto_nota')
                ->label('Foto nota')
                ->disk('local')
                ->directory('nota')
                ->visibility('private')
                ->image(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['alokasi.rdkk.keanggotaan.petani', 'alokasi.jenisPupuk']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tanggal_tebus')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('alokasi.rdkk.keanggotaan.petani.nama')->label('Petani')->searchable(),
                TextColumn::make('alokasi.jenisPupuk.nama')->label('Pupuk'),
                TextColumn::make('alokasi.musim_tanam')->label('MT'),
                TextColumn::make('jumlah_kg')->label('Jumlah (kg)')->numeric(),
                TextColumn::make('no_bukti')->label('No. bukti')->searchable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (JenisStatusPenebusan $state): string => $state->label())
                    ->color(fn (JenisStatusPenebusan $state): string => $state->color()),
                TextColumn::make('alasan_sanggah')->label('Alasan sanggah')->wrap()->toggleable(),
                TextColumn::make('penjelasan')->wrap()->toggleable(),
                TextColumn::make('alasan')->label('Alasan batal')->wrap()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(JenisStatusPenebusan::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('selesaikanSanggahan')
                    ->label('Tanggapi sanggahan')
                    ->color('warning')
                    ->visible(fn (Penebusan $record): bool => $record->status === JenisStatusPenebusan::Disanggah)
                    ->schema([Textarea::make('penjelasan')->required()])
                    ->action(fn (Penebusan $record, array $data) => static::jalankan(fn () => app(PenebusanService::class)->selesaikanSanggahan($record, $data['penjelasan']))),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (Penebusan $record): bool => $record->status !== JenisStatusPenebusan::Dibatalkan)
                    ->requiresConfirmation()
                    ->schema([Textarea::make('alasan')->label('Alasan pembatalan')->required()])
                    ->action(fn (Penebusan $record, array $data) => static::jalankan(fn () => app(PenebusanService::class)->batalkan($record, $data['alasan']))),
            ]);
    }

    public static function jalankan(\Closure $aksi): void
    {
        try {
            $aksi();
            Notification::make()->title('Berhasil')->success()->send();
        } catch (ValidationException $e) {
            Notification::make()->title('Gagal')->body(collect($e->errors())->flatten()->implode("\n"))->danger()->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPenebusans::route('/'),
            'create' => CreatePenebusan::route('/create'),
        ];
    }
}
