<?php

namespace App\Filament\Petani\Resources\PersetujuanKetuas;

use App\Enums\StatusPengajuan;
use App\Filament\Admin\Resources\Penebusans\PenebusanResource;
use App\Filament\Petani\Resources\PersetujuanKetuas\Pages\ListPersetujuanKetuas;
use App\Models\Pengajuan;
use App\Services\PengajuanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PersetujuanKetuaResource extends Resource
{
    protected static ?string $model = Pengajuan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?string $modelLabel = 'Persetujuan';

    protected static ?string $pluralModelLabel = 'Persetujuan kelompok';

    protected static ?string $slug = 'persetujuan';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('ketua_kelompok') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('kelompokTani', fn (Builder $q) => $q->where('ketua_id', auth()->user()?->petani_id))
            ->with(['petani', 'kelompokTani', 'verifikasi']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Tanggal')->date('d M Y'),
                TextColumn::make('petani.nama')->label('Pemohon'),
                TextColumn::make('jenis')->badge(),
                TextColumn::make('tahun'),
                TextColumn::make('detail')->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE) : '-')->wrap(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (StatusPengajuan $state): string => $state->label())
                    ->color(fn (StatusPengajuan $state): string => $state->color()),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui')
                    ->color('success')
                    ->visible(fn (Pengajuan $record): bool => $record->status === StatusPengajuan::Diajukan)
                    ->requiresConfirmation()
                    ->action(function (Pengajuan $record): void {
                        Gate::authorize('verifikasiKetua', $record);
                        PenebusanResource::jalankan(fn () => app(PengajuanService::class)->setujuiKetua($record, auth()->user()));
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (Pengajuan $record): bool => $record->status === StatusPengajuan::Diajukan)
                    ->schema([Textarea::make('catatan')->label('Alasan')->required()])
                    ->action(function (Pengajuan $record, array $data): void {
                        Gate::authorize('verifikasiKetua', $record);
                        PenebusanResource::jalankan(fn () => app(PengajuanService::class)->tolakPengajuan($record, auth()->user(), 'ketua', $data['catatan']));
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPersetujuanKetuas::route('/'),
        ];
    }
}
