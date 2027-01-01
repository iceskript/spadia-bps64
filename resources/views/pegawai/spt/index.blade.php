<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">SPT Saya</h2></x-slot>
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <search>
            <form action="{{ route('pegawai.spt.index') }}" method="GET" aria-labelledby="spt-filter-heading" class="flex flex-wrap items-end gap-4 rounded-md bg-white p-4 shadow-sm">
                <h3 id="spt-filter-heading" class="sr-only">Filter SPT saya</h3>
                <div>
                    <label for="status" class="block">Status SPT</label>
                    <select id="status" name="status" class="mt-1 rounded-md border-gray-300">
                        <option value="">Semua status</option>
                        <option value="panjar" @selected(request('status') === 'panjar')>Panjar</option>
                        <option value="rampung" @selected(request('status') === 'rampung')>Rampung</option>
                    </select>
                </div>
                <div>
                    <label for="tahun" class="block">Tahun</label>
                    <input id="tahun" name="tahun" type="number" min="1900" max="9999" value="{{ request('tahun') }}" class="mt-1 rounded-md border-gray-300">
                </div>
                <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-white">Terapkan filter</button>
                <a href="{{ route('pegawai.spt.index') }}" class="rounded-md border px-4 py-2">Hapus filter</a>
            </form>
        </search>

        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm" tabindex="0" role="region" aria-labelledby="pegawai-spt-caption">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption id="pegawai-spt-caption" class="pb-3 text-left font-semibold">Daftar SPT yang melibatkan Anda</caption>
                <thead>
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-3 py-2">Nomor SPT</th>
                        <th scope="col" class="whitespace-nowrap px-3 py-2">Tanggal perjalanan</th>
                        <th scope="col" class="whitespace-nowrap px-3 py-2">Tujuan</th>
                        <th scope="col" class="whitespace-nowrap px-3 py-2">Status SPT</th>
                        <th scope="col" class="whitespace-nowrap px-3 py-2">Status verifikasi</th>
                        <th scope="col" class="px-3 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($data as $item)
                        <tr>
                            <th scope="row" class="whitespace-nowrap px-3 py-2">{{ $item->spt->no_spt }}</th>
                            <td class="whitespace-nowrap px-3 py-2">
                                {{ $item->spt->dari_tanggal->format('d-m-Y') }} – {{ $item->spt->sampai_tanggal->format('d-m-Y') }}
                            </td>
                            <td class="px-3 py-2">{{ $item->spt->tujuan_dalam_daerah ?: $item->spt->tujuan_1 }}{{ $item->spt->tujuan_2 ? ' / '.$item->spt->tujuan_2 : '' }}</td>
                            <td class="px-3 py-2">{{ ucfirst($item->spt->status_spt) }}</td>
                            <td class="px-3 py-2">{{ $item->realisasi ? ucfirst($item->realisasi->status_verifikasi) : 'Belum diisi' }}</td>
                            <td class="whitespace-nowrap px-3 py-2"><a href="{{ route('pegawai.spt.show', $item) }}">Lihat detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4">Belum ada SPT untuk ditampilkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $data->links() }}</div>
        </div>
    </div>
</x-app-layout>
