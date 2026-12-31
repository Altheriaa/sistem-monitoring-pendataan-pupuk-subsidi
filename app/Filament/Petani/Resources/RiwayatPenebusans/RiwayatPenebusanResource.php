<?php

namespace App\Filament\Petani\Resources\RiwayatPenebusans;

use App\Enums\JenisStatusPenebusan;
use App\Filament\Petani\Resources\RiwayatPenebusans\Pages\ListRiwayatPenebusans;
use App\Models\Penebusan;
use App\Services\PenebusanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class RiwayatPenebusanResource extends Resource
{
    protected static ?string $model = Penebusan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $modelLabel = 'Riwayat penebusan';

    protected static ?string $pluralModelLabel = 'Riwayat penebusan';

    protected static ?string $slug = 'riwayat';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('alokasi.rdkk.keanggotaan', fn (Builder $q) => $q->where('petani_id', auth()->user()?->petani_id))
            ->with(['alokasi.jenisPupuk', 'alokasi.rdkk.keanggotaan']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal_tebus', 'desc')
            ->columns([
                TextColumn::make('tanggal_tebus')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('alokasi.rdkk.keanggotaan.tahun')->label('Tahun'),
                TextColumn::make('alokasi.jenisPupuk.nama')->label('Pupuk'),
                TextColumn::make('alokasi.musim_tanam')->label('MT'),
                TextColumn::make('jumlah_kg')->label('Jumlah (kg)')->numeric(),
                TextColumn::make('no_bukti')->label('No. bukti'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (JenisStatusPenebusan $state): string => $state->label())
                    ->color(fn (JenisStatusPenebusan $state): string => $state->color()),
                TextColumn::make('penjelasan')->label('Tanggapan admin')->wrap(),
            ])
            ->recordActions([
                Action::make('sesuai')
                    ->label('Sesuai')
                    ->color('success')
                    ->visible(fn (Penebusan $record): bool => $record->status === JenisStatusPenebusan::Tercatat)
                    ->requiresConfirmation()
                    ->action(function (Penebusan $record): void {
                        Gate::authorize('respond', $record);
                        app(PenebusanService::class)->konfirmasi($record);
                        Notification::make()->title('Terima kasih, penebusan dikonfirmasi')->success()->send();
                    }),
                Action::make('tidakSesuai')
                    ->label('Tidak sesuai')
                    ->color('danger')
                    ->visible(fn (Penebusan $record): bool => $record->status === JenisStatusPenebusan::Tercatat)
                    ->schema([Textarea::make('alasan')->label('Alasan')->required()])
                    ->action(function (Penebusan $record, array $data): void {
                        Gate::authorize('respond', $record);
                        app(PenebusanService::class)->sanggah($record, $data['alasan']);
                        Notification::make()->title('Sanggahan dikirim ke admin')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRiwayatPenebusans::route('/'),
        ];
    }
}
