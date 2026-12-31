@php($livewire = $getLivewire())

@if ($livewire->pratinjau !== [])
    <x-filament::section heading="Pratinjau ({{ count($livewire->pratinjau) }} petani)">
        @if ($livewire->kesalahan !== [])
            <div class="mb-4 text-sm text-danger-600">
                <p class="font-semibold">Kesalahan yang harus diperbaiki:</p>
                <ul class="list-disc pl-5">
                    @foreach ($livewire->kesalahan as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($livewire->selisih !== [])
            <div class="mb-4 text-sm text-warning-600">
                <p class="font-semibold">Total tidak cocok dengan kertas (dokumen akan disimpan sebagai draf):</p>
                <ul class="list-disc pl-5">
                    @foreach ($livewire->selisih as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-4 text-sm">
            <p class="font-semibold">Total per pupuk (kg):</p>
            <p>
                @foreach ($livewire->totalHitung as $kode => $jumlah)
                    <span class="mr-3">{{ $kode }}: {{ number_format($jumlah, 0, ',', '.') }}</span>
                @endforeach
            </p>
        </div>

        <div class="overflow-x-auto text-sm">
            <table class="w-full text-left">
                <thead>
                    <tr>
                        <th class="p-1">NIK</th>
                        <th class="p-1">Nama</th>
                        <th class="p-1">Luas (ha)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($livewire->pratinjau as $row)
                        <tr>
                            <td class="p-1">{{ substr($row['nik'], 0, 4) }}********{{ substr($row['nik'], -4) }}</td>
                            <td class="p-1">{{ $row['nama'] }}</td>
                            <td class="p-1">{{ $row['luas_ha'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
@endif
