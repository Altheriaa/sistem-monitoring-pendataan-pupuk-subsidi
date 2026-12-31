<?php

namespace App\Filament\Admin\Pages;

use App\Exports\LaporanExport;
use App\Models\Desa;
use App\Models\KelompokTani;
use App\Services\LaporanService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Laporan extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Penebusan';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.admin.pages.laporan';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['tahun' => (int) now()->format('Y')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(3)
            ->components([
                TextInput::make('tahun')->numeric()->live(onBlur: true),
                Select::make('desa_id')->label('Desa')->options(fn () => Desa::query()->orderBy('nama')->pluck('nama', 'id')->all())->live()->searchable(),
                Select::make('kelompok_tani_id')->label('Kelompok')->options(fn () => KelompokTani::query()->orderBy('nama')->pluck('nama', 'id')->all())->live()->searchable(),
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function baris(): Collection
    {
        return app(LaporanService::class)->baris(
            filled($this->data['tahun'] ?? null) ? (int) $this->data['tahun'] : null,
            filled($this->data['desa_id'] ?? null) ? (int) $this->data['desa_id'] : null,
            filled($this->data['kelompok_tani_id'] ?? null) ? (int) $this->data['kelompok_tani_id'] : null,
        );
    }

    public function ekspor(): BinaryFileResponse
    {
        return Excel::download(new LaporanExport($this->baris()), 'laporan-pupuk.xlsx');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ekspor')->label('Ekspor Excel')->icon('heroicon-o-arrow-down-tray')->action('ekspor'),
        ];
    }
}
