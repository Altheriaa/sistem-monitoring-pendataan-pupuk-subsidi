<?php

namespace App\Filament\Admin\Resources\Aktivitas;

use App\Filament\Admin\Resources\Aktivitas\Pages\ListAktivitas;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class AktivitasResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Penebusan';

    protected static ?string $modelLabel = 'Log perubahan';

    protected static ?string $pluralModelLabel = 'Log perubahan';

    protected static ?string $slug = 'log-perubahan';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('causer.name')->label('Pelaku')->default('-'),
                TextColumn::make('subject_type')->label('Data')->formatStateUsing(fn (?string $state): string => class_basename((string) $state)),
                TextColumn::make('subject_id')->label('ID'),
                TextColumn::make('event')->label('Aksi')->badge(),
                TextColumn::make('properties')->label('Perubahan')->wrap()
                    ->formatStateUsing(fn ($state): string => json_encode($state, JSON_UNESCAPED_UNICODE)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAktivitas::route('/'),
        ];
    }
}
