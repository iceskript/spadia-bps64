<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Persetujuan realisasi SPD</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        <p><a href="{{ route('approval.riwayat') }}">Lihat riwayat approval</a></p>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Realisasi SPD yang menunggu verifikasi keuangan</caption>
                <thead>
                    <tr>
                        <th scope="col" class="px-3 py-2">SPT</th>
                        <th scope="col" class="px-3 py-2">Pegawai</th>
                        <th scope="col" class="px-3 py-2">Total acuan</th>
                        <th scope="col" class="px-3 py-2">Total realisasi</th>
                        <th scope="col" class="px-3 py-2">Selisih</th>
                        <th scope="col" class="px-3 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr>
                            <th scope="row" class="px-3 py-2">{{ $item->sptPegawai?->spt?->no_spt ?? 'SPT tidak tersedia' }}</th>
                            <td class="px-3 py-2">{{ $item->sptPegawai?->pegawai?->nama ?? 'Pegawai tidak tersedia' }}</td>
                            <td class="px-3 py-2">{{ $item->sptPegawai?->acuan_total }}</td>
                            <td class="px-3 py-2">{{ $item->real_total }}</td>
                            <td class="px-3 py-2">{{ $item->selisih_total }}</td>
                            <td class="px-3 py-2"><a href="{{ route('approval.show', $item) }}">Periksa realisasi</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-4">Tidak ada realisasi yang menunggu verifikasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
