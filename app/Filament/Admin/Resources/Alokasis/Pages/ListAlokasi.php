<?php

namespace App\Filament\Admin\Resources\Alokasis\Pages;

use App\Filament\Admin\Resources\Alokasis\AlokasiResource;
use App\Models\Alokasi;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListAlokasi extends ListRecords
{
    protected static string $resource = AlokasiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('salinDariKebutuhan')
                ->label('Salin dari kebutuhan')
                ->icon('heroicon-o-document-duplicate')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Alokasi yang masih kosong pada kelompok terpilih diisi sama dengan kebutuhan. Gunakan hanya setelah data dicocokkan dengan i-Pubers.')
                ->action(function (): void {
                    $kelompokId = $this->tableFilters['periode']['kelompok_tani_id'] ?? null;

                    if (blank($kelompokId)) {
                        Notification::make()->title('Pilih kelompok tani pada filter terlebih dahulu')->danger()->send();

                        return;
                    }

                    $ids = $this->getFilteredTableQuery()->whereNull('alokasi.alokasi_kg')->pluck('alokasi.id');

                    Alokasi::query()->whereIn('id', $ids)->get()->each(
                        fn (Alokasi $alokasi) => $alokasi->update(['alokasi_kg' => $alokasi->kebutuhan_kg])
                    );

                    Notification::make()->title("{$ids->count()} alokasi diisi dari kebutuhan")->success()->send();
                }),
        ];
    }
}
