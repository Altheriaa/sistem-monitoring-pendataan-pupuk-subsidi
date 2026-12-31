<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Pages\Concerns\MembangunFormRdkk;
use App\Models\KelompokTani;
use App\Services\ImportRdkkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\View;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ImportRdkk extends Page implements HasSchemas
{
    use InteractsWithSchemas;
    use MembangunFormRdkk;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    protected static string|UnitEnum|null $navigationGroup = 'RDKK dan Alokasi';

    protected static ?string $navigationLabel = 'Import RDKK Excel';

    protected static ?string $title = 'Import RDKK dari Excel';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var list<array<string, mixed>> */
    public array $pratinjau = [];

    /** @var list<string> */
    public array $kesalahan = [];

    /** @var list<string> */
    public array $selisih = [];

    /** @var array<string, int> */
    public array $totalHitung = [];

    public bool $siapSimpan = false;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->bagianKelompok(),
                ...$this->bagianTotalKertas(),
                FileUpload::make('file_excel')
                    ->label('File Excel (.xlsx)')
                    ->helperText('Kolom: nik, nama, luas_ha, urea_mt1 … za_mt3. Format NIK harus teks.')
                    ->disk('local')
                    ->directory('import-rdkk')
                    ->visibility('private')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel', 'text/csv'])
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('buatPratinjau')
                ->footer([
                    Actions::make([
                        Action::make('pratinjau')->label('Pratinjau')->submit('buatPratinjau'),
                        Action::make('simpan')
                            ->label('Simpan')
                            ->color('success')
                            ->action('simpan')
                            ->visible(fn (): bool => $this->siapSimpan),
                    ]),
                ]),
            View::make('filament.admin.pages.pratinjau-rdkk'),
        ]);
    }

    public function buatPratinjau(): void
    {
        $data = $this->form->getState();
        $service = app(ImportRdkkService::class);

        $path = Storage::disk('local')->path($data['file_excel']);
        $baris = $service->normalisasi($service->bacaExcel($path));

        $this->kesalahan = $service->validasi($baris);
        $total = $service->totalPerPupuk($baris);
        $this->totalHitung = $total;
        $this->selisih = $service->selisihTotal($total, array_filter($data['total_kertas'] ?? [], fn ($v) => filled($v)));
        $this->pratinjau = $baris;
        $this->siapSimpan = $this->kesalahan === [];
    }

    public function simpan(): void
    {
        if (! $this->siapSimpan) {
            return;
        }

        $data = $this->form->getState();
        $service = app(ImportRdkkService::class);

        $dokumen = $service->simpan(
            KelompokTani::query()->findOrFail($data['kelompok_tani_id']),
            (int) $data['tahun'],
            $data['komoditas'],
            $this->pratinjau,
            $data['total_kertas'] ?? null,
            'import',
            auth()->user(),
            $data['file_foto'] ?? null,
        );

        Notification::make()
            ->title($dokumen->status === 'final' ? 'RDKK diimpor (final)' : 'RDKK diimpor sebagai draf')
            ->success()
            ->send();

        $this->pratinjau = [];
        $this->siapSimpan = false;
        $this->form->fill();
    }
}
