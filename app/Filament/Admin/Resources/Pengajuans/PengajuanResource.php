<?php

namespace App\Filament\Admin\Resources\Pengajuans;

use App\Enums\StatusPengajuan;
use App\Filament\Admin\Resources\Penebusans\PenebusanResource;
use App\Filament\Admin\Resources\Pengajuans\Pages\ListPengajuans;
use App\Models\Pengajuan;
use App\Services\PengajuanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PengajuanResource extends Resource
{
    protected static ?string $model = Pengajuan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Pengajuan';

    protected static ?string $modelLabel = 'Pengajuan';

    protected static ?string $pluralModelLabel = 'Pengajuan';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['petani', 'kelompokTani', 'verifikasi']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Tanggal')->date('d M Y'),
                TextColumn::make('petani.nama')->label('Petani')->searchable(),
                TextColumn::make('jenis')->badge(),
                TextColumn::make('kelompokTani.nama')->label('Kelompok'),
                TextColumn::make('tahun'),
                TextColumn::make('detail')->label('Detail')->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_UNICODE) : '-')->wrap()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (StatusPengajuan $state): string => $state->label())
                    ->color(fn (StatusPengajuan $state): string => $state->color()),
                TextColumn::make('catatan')->label('Catatan terakhir')
                    ->state(fn (Pengajuan $record): ?string => $record->verifikasi->last()?->catatan)->wrap(),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui')
                    ->color('success')
                    ->visible(fn (Pengajuan $record): bool => $record->status === StatusPengajuan::DisetujuiKetua
                        || ($record->status === StatusPengajuan::Diajukan && $record->kelompokTani?->ketua_id === null))
                    ->schema([Textarea::make('catatan')->label('Catatan (mis. hasil pemeriksaan PPL)')])
                    ->action(fn (Pengajuan $record, array $data) => PenebusanResource::jalankan(
                        fn () => app(PengajuanService::class)->setujuiAdmin($record, auth()->user(), $data['catatan'] ?? null)
                    )),
                Action::make('tolak')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (Pengajuan $record): bool => in_array($record->status, [StatusPengajuan::Diajukan, StatusPengajuan::DisetujuiKetua], true))
                    ->schema([Textarea::make('catatan')->label('Alasan')->required()])
                    ->action(fn (Pengajuan $record, array $data) => PenebusanResource::jalankan(
                        fn () => app(PengajuanService::class)->tolakPengajuan($record, auth()->user(), 'admin', $data['catatan'])
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPengajuans::route('/'),
        ];
    }
}
