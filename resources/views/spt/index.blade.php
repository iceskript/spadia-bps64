<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Daftar SPT</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if (session('warning'))<p role="alert">{{ session('warning') }}</p>@endif
        <p><a href="{{ route('spt.create') }}">Buat SPT</a></p>
        <search>
            <form action="{{ route('spt.index') }}" method="GET" aria-labelledby="spt-filter-heading">
                <h3 id="spt-filter-heading">Cari dan filter SPT</h3>
                <div>
                    <label for="spt-search">Pencarian nomor atau tujuan</label>
                    <input id="spt-search" name="search" type="search" value="{{ request('search') }}">
                </div>
                <div>
                    <label for="spt-year">Tahun</label>
                    <select id="spt-year" name="tahun">
                        <option value="">Semua tahun</option>
                        @foreach ($years as $year)
                            <option value="{{ $year }}" @selected((string) request('tahun') === (string) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="spt-status">Status</label>
                    <select id="spt-status" name="status">
                        <option value="">Semua status</option>
                        @foreach (['panjar', 'rampung'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="spt-kegiatan">Kegiatan</label>
                    <select id="spt-kegiatan" name="kegiatan_id">
                        <option value="">Semua kegiatan</option>
                        @foreach ($kegiatans as $kegiatan)
                            <option value="{{ $kegiatan->id }}" @selected((string) request('kegiatan_id') === (string) $kegiatan->id)>
                                {{ $kegiatan->kode }} — {{ $kegiatan->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit">Terapkan filter</button>
                <a href="{{ route('spt.index') }}">Hapus filter</a>
            </form>
        </search>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar surat perintah tugas</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Nomor SPT</th><th scope="col" class="px-3 py-2">Kegiatan</th><th scope="col" class="px-3 py-2">Tujuan</th><th scope="col" class="px-3 py-2">Tanggal</th><th scope="col" class="px-3 py-2">Lama</th><th scope="col" class="px-3 py-2">Status</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr>
                            <th scope="row" class="px-3 py-2">{{ $item->no_spt }}</th>
                            <td class="px-3 py-2">{{ $item->kegiatan?->nama ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $item->tujuan_1 }}{{ $item->tujuan_2 ? ' / '.$item->tujuan_2 : '' }}</td>
                            <td class="px-3 py-2">{{ $item->dari_tanggal->format('d-m-Y') }} – {{ $item->sampai_tanggal->format('d-m-Y') }}</td>
                            <td class="px-3 py-2">{{ $item->lama }} hari</td>
                            <td class="px-3 py-2">{{ ucfirst($item->status_spt) }}</td>
                            <td class="px-3 py-2"><a href="{{ route('spt.show', $item) }}">Detail</a> · <a href="{{ route('spt.edit', $item) }}">Ubah</a></td>
                        </tr>
                    @empty<tr><td colspan="7" class="px-3 py-4">Belum ada data SPT.</td></tr>@endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
