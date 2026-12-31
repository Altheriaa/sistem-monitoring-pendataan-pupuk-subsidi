<x-filament-panels::page>
    {{ $this->form }}

    <x-filament::section>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="p-2">Desa</th>
                        <th class="p-2">Kelompok</th>
                        <th class="p-2">Petani</th>
                        <th class="p-2">NIK</th>
                        <th class="p-2">Pupuk</th>
                        <th class="p-2 text-right">Kebutuhan</th>
                        <th class="p-2 text-right">Alokasi</th>
                        <th class="p-2 text-right">Terpakai</th>
                        <th class="p-2 text-right">Sisa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->baris() as $b)
                        <tr>
                            <td class="p-2">{{ $b['desa'] }}</td>
                            <td class="p-2">{{ $b['kelompok'] }}</td>
                            <td class="p-2">{{ $b['petani'] }}</td>
                            <td class="p-2">{{ $b['nik'] }}</td>
                            <td class="p-2">{{ $b['pupuk'] }}</td>
                            <td class="p-2 text-right">{{ number_format($b['kebutuhan_kg'], 0, ',', '.') }}</td>
                            <td class="p-2 text-right">{{ $b['alokasi_kg'] === null ? 'belum ditetapkan' : number_format($b['alokasi_kg'], 0, ',', '.') }}</td>
                            <td class="p-2 text-right">{{ number_format($b['terpakai_kg'], 0, ',', '.') }}</td>
                            <td class="p-2 text-right">{{ $b['sisa_kg'] === null ? '-' : number_format($b['sisa_kg'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td class="p-2 text-gray-500" colspan="9">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
