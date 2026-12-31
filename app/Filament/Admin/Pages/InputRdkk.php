<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Pages\Concerns\MembangunFormRdkk;
use App\Models\JenisPupuk;
use App\Models\KelompokTani;
use App\Services\ImportRdkkService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class InputRdkk extends Page implements HasSchemas
{
    use InteractsWithSchemas;
    use MembangunFormRdkk;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'RDKK dan Alokasi';

    protected static ?string $navigationLabel = 'Input RDKK';

    protected static ?string $title = 'Input RDKK';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $kolomPupuk = [];

        foreach (JenisPupuk::query()->orderBy('id')->get() as $pupuk) {
            foreach ([1, 2, 3] as $mt) {
                $kolomPupuk[] = TextInput::make(strtolower($pupuk->kode).'_mt'.$mt)
                    ->label("{$pupuk->nama} MT{$mt} (kg)")
                    ->numeric()
                    ->minValue(0)
                    ->default(0);
            }
        }

        return $schema
            ->statePath('data')
            ->components([
                ...$this->bagianKelompok(),
                ...$this->bagianTotalKertas(),
                Repeater::make('baris')
                    ->label('Petani')
                    ->columnSpanFull()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['nama'] ?? null)
                    ->addActionLabel('Tambah petani')
                    ->minItems(1)
                    ->schema([
                        TextInput::make('nik')->label('NIK')->required()->length(16)->rule('digits:16'),
                        TextInput::make('nama')->required()->maxLength(255),
                        TextInput::make('luas_ha')->label('Luas (ha)')->numeric()->minValue(0.001)->step(0.001)->required(),
                        Fieldset::make('Kebutuhan pupuk')->columns(3)->schema($kolomPupuk),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan RDKK')->submit('simpan'),
                    ]),
                ]),
        ]);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();
        $service = app(ImportRdkkService::class);
        $baris = $service->normalisasi(array_values($data['baris'] ?? []));

        $kesalahan = $service->validasi($baris);

        if ($kesalahan !== []) {
            Notification::make()->title('Data belum valid')->body(implode("\n", $kesalahan))->danger()->send();

            return;
        }

        $dokumen = $service->simpan(
            KelompokTani::query()->findOrFail($data['kelompok_tani_id']),
            (int) $data['tahun'],
            $data['komoditas'],
            $baris,
            $data['total_kertas'] ?? null,
            'manual',
            auth()->user(),
            $data['file_foto'] ?? null,
        );

        $selisih = $service->selisihTotal($service->totalPerPupuk($baris), array_filter($data['total_kertas'] ?? [], fn ($v) => filled($v)));

        $notif = Notification::make()->title($dokumen->status === 'final' ? 'RDKK disimpan (final)' : 'RDKK disimpan sebagai draf');

        if ($selisih !== []) {
            $notif->body("Total tidak cocok dengan kertas:\n".implode("\n", $selisih))->warning();
        } else {
            $notif->success();
        }

        $notif->send();

        $this->form->fill();
    }
}
