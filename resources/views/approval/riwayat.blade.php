<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Riwayat approval realisasi</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        <p><a href="{{ route('approval.index') }}">Kembali ke approval pending</a></p>
        <search>
            <form action="{{ route('approval.riwayat') }}" method="GET" aria-labelledby="history-filter-heading">
                <h3 id="history-filter-heading">Filter riwayat</h3>
                <div>
                    <label for="history-status">Status</label>
                    <select id="history-status" name="status">
                        <option value="">Semua status</option>
                        @foreach (['approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="history-from">Dari tanggal verifikasi</label>
                    <input id="history-from" name="from" type="date" value="{{ request('from') }}">
                </div>
                <div>
                    <label for="history-to">Sampai tanggal verifikasi</label>
                    <input id="history-to" name="to" type="date" value="{{ request('to') }}">
                </div>
                <button type="submit">Terapkan filter</button>
                <a href="{{ route('approval.riwayat') }}">Hapus filter</a>
            </form>
        </search>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Riwayat seluruh realisasi yang sudah diverifikasi</caption>
                <thead><tr><th scope="col" class="px-3 py-2">SPT</th><th scope="col" class="px-3 py-2">Pegawai</th><th scope="col" class="px-3 py-2">Total realisasi</th><th scope="col" class="px-3 py-2">Status</th><th scope="col" class="px-3 py-2">Diverifikasi oleh</th><th scope="col" class="px-3 py-2">Tanggal</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr>
                            <th scope="row" class="px-3 py-2">{{ $item->sptPegawai?->spt?->no_spt ?? 'SPT tidak tersedia' }}</th>
                            <td class="px-3 py-2">{{ $item->sptPegawai?->pegawai?->nama ?? 'Pegawai tidak tersedia' }}</td>
                            <td class="px-3 py-2">{{ $item->real_total }}</td>
                            <td class="px-3 py-2">{{ ucfirst($item->status_verifikasi) }}</td>
                            <td class="px-3 py-2">{{ $item->verifiedBy?->name ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $item->verified_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td class="px-3 py-2"><a href="{{ route('approval.show', $item) }}">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-4">Belum ada riwayat approval.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
