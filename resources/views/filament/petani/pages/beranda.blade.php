<x-filament-panels::page>
    @if ($this->daftarTahun()->isNotEmpty())
        <div class="max-w-xs">
            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="tahun">
                    @foreach ($this->daftarTahun() as $th)
                        <option value="{{ $th }}">Tahun {{ $th }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>

        <div class="grid gap-3 sm:hidden">
            @forelse ($this->daftarAlokasi() as $a)
                <x-filament::section>
                    <p class="font-semibold">{{ $a->jenisPupuk->nama }} · MT{{ $a->musim_tanam }}</p>
                    @if ($a->alokasi_kg === null)
                        <p class="text-sm text-gray-500">Belum ditetapkan</p>
                    @else
                        <p class="text-sm">Alokasi {{ number_format($a->alokasi_kg, 0, ',', '.') }} kg · Terpakai {{ number_format((int) $a->terpakai, 0, ',', '.') }} kg</p>
                        <p class="text-lg font-bold">Sisa {{ number_format($a->alokasi_kg - (int) $a->terpakai, 0, ',', '.') }} kg</p>
                    @endif
                </x-filament::section>
            @empty
                <p class="text-sm text-gray-500">Belum ada data untuk tahun ini.</p>
            @endforelse
        </div>

        <x-filament::section class="hidden sm:block">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        <th class="p-2">Pupuk</th>
                        <th class="p-2">MT</th>
                        <th class="p-2 text-right">Alokasi (kg)</th>
                        <th class="p-2 text-right">Terpakai (kg)</th>
                        <th class="p-2 text-right">Sisa (kg)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->daftarAlokasi() as $a)
                        <tr>
                            <td class="p-2">{{ $a->jenisPupuk->nama }}</td>
                            <td class="p-2">{{ $a->musim_tanam }}</td>
                            @if ($a->alokasi_kg === null)
                                <td class="p-2 text-right text-gray-500" colspan="3">Belum ditetapkan</td>
                            @else
                                <td class="p-2 text-right">{{ number_format($a->alokasi_kg, 0, ',', '.') }}</td>
                                <td class="p-2 text-right">{{ number_format((int) $a->terpakai, 0, ',', '.') }}</td>
                                <td class="p-2 text-right font-semibold">{{ number_format($a->alokasi_kg - (int) $a->terpakai, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="p-2 text-gray-500" colspan="5">Belum ada data untuk tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    @else
        <p class="text-sm text-gray-500">Data alokasi Anda belum tersedia. Hubungi admin kios.</p>
    @endif
</x-filament-panels::page>
