<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Laporan perjalanan dinas</h2></x-slot>
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <p>Data laporan hanya mencakup realisasi yang telah disetujui.</p>

        <search>
            <form action="{{ route('laporan.index') }}" method="GET" aria-labelledby="report-filter-heading" class="space-y-4 rounded-md bg-white p-4 shadow-sm">
                <h3 id="report-filter-heading" class="font-semibold">Filter laporan</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="jenis_laporan" class="block">Jenis laporan</label>
                        <select id="jenis_laporan" name="jenis_laporan" class="mt-1 block w-full rounded-md border-gray-300">
                            @foreach ($jenisOptions as $value => $label)
                                <option value="{{ $value }}" @selected($jenis === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tahun" class="block">Tahun SPT</label>
                        <input id="tahun" name="tahun" type="number" min="1900" max="9999" value="{{ $filters['tahun'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label for="bulan" class="block">Bulan perjalanan (1-12)</label>
                        <input id="bulan" name="bulan" type="number" min="1" max="12" value="{{ $filters['bulan'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label for="bagian_id" class="block">Bagian</label>
                        <select id="bagian_id" name="bagian_id" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="">Semua bagian</option>
                            @foreach ($bagians as $bagian)
                                <option value="{{ $bagian->id }}" @selected((string) ($filters['bagian_id'] ?? '') === (string) $bagian->id)>{{ $bagian->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="golongan" class="block">Golongan</label>
                        <input id="golongan" name="golongan" type="text" maxlength="20" value="{{ $filters['golongan'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label for="jabatan_id" class="block">Jabatan</label>
                        <select id="jabatan_id" name="jabatan_id" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="">Semua jabatan</option>
                            @foreach ($jabatans as $jabatan)
                                <option value="{{ $jabatan->id }}" @selected((string) ($filters['jabatan_id'] ?? '') === (string) $jabatan->id)>{{ $jabatan->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pegawai_id" class="block">Pegawai</label>
                        <select id="pegawai_id" name="pegawai_id" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="">Pilih pegawai untuk laporan per pegawai</option>
                            @foreach ($pegawais as $pegawai)
                                <option value="{{ $pegawai->id }}" @selected((string) ($filters['pegawai_id'] ?? '') === (string) $pegawai->id)>{{ $pegawai->nama }} ({{ $pegawai->nip }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenis_perjalanan" class="block">Jenis perjalanan</label>
                        <input id="jenis_perjalanan" name="jenis_perjalanan" type="text" maxlength="50" value="{{ $filters['jenis_perjalanan'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label for="tahun_awal" class="block">Tahun awal</label>
                        <input id="tahun_awal" name="tahun_awal" type="number" min="1900" max="9999" value="{{ $filters['tahun_awal'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </div>
                    <div>
                        <label for="tahun_akhir" class="block">Tahun akhir</label>
                        <input id="tahun_akhir" name="tahun_akhir" type="number" min="1900" max="9999" value="{{ $filters['tahun_akhir'] ?? '' }}" class="mt-1 block w-full rounded-md border-gray-300">
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-white">Terapkan filter</button>
                    <a href="{{ route('laporan.index') }}" class="rounded-md border px-4 py-2">Hapus filter</a>
                    <a href="{{ route('laporan.pdf', request()->query()) }}" class="rounded-md border px-4 py-2">Unduh PDF</a>
                    <a href="{{ route('laporan.xls', request()->query()) }}" class="rounded-md border px-4 py-2">Unduh Excel</a>
                </div>
            </form>
        </search>

        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm" tabindex="0" role="region" aria-labelledby="report-table-caption">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption id="report-table-caption" class="pb-3 text-left font-semibold">{{ $jenisOptions[$jenis] }}</caption>
                <thead>
                    <tr>
                        @foreach ($columns as $label)
                            <th scope="col" class="whitespace-nowrap px-3 py-2">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($data as $row)
                        <tr>
                            @foreach ($columns as $key => $label)
                                @php($value = data_get($row, $key))
                                <td class="whitespace-nowrap px-3 py-2">
                                    @if (in_array($key, ['dari_tanggal', 'sampai_tanggal'], true) && $value)
                                        {{ \Illuminate\Support\Carbon::parse($value)->format('d-m-Y') }}
                                    @else
                                        {{ $value ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="px-3 py-4">Tidak ada realisasi disetujui untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $data->links() }}</div>
        </div>
    </div>
</x-app-layout>
