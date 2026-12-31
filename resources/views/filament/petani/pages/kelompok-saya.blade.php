<x-filament-panels::page>
    <div class="max-w-xs">
        <x-filament::input.wrapper>
            <x-filament::input type="number" wire:model.live.debounce.500ms="tahun" />
        </x-filament::input.wrapper>
    </div>

    @foreach ($this->daftarKelompok() as $kelompok)
        @php($rekap = $this->rekap($kelompok))
        <x-filament::section :heading="$kelompok->nama">
            <p class="mb-3 text-sm">{{ $rekap->count() }} anggota · {{ $rekap->sum(fn ($r) => (float) $r['luas']) }} ha</p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="p-2">Anggota</th>
                            <th class="p-2 text-right">Luas (ha)</th>
                            <th class="p-2">Kebutuhan (kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekap as $baris)
                            <tr>
                                <td class="p-2">{{ $baris['petani'] }}</td>
                                <td class="p-2 text-right">{{ $baris['luas'] }}</td>
                                <td class="p-2">
                                    @foreach ($baris['kebutuhan'] as $pupuk => $kg)
                                        <span class="mr-2">{{ $pupuk }}: {{ number_format($kg, 0, ',', '.') }}</span>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td class="p-2 text-gray-500" colspan="3">Belum ada anggota pada tahun ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
