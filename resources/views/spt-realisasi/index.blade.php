<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Realisasi SPT</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <p><a href="{{ route('spt-realisasi.create') }}">Isi realisasi</a></p>
        @if (auth()->user()->hasRole('keuangan'))
            <p><a href="{{ route('approval.index') }}">Buka verifikasi pending</a></p>
        @endif
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar penugasan dan realisasi SPT</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Nomor SPT</th><th scope="col" class="px-3 py-2">Pegawai</th><th scope="col" class="px-3 py-2">Tujuan</th><th scope="col" class="px-3 py-2">Acuan</th><th scope="col" class="px-3 py-2">Realisasi</th><th scope="col" class="px-3 py-2">Status</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr>
                            <th scope="row" class="px-3 py-2">{{ $item->spt?->no_spt ?? 'SPT tidak tersedia' }}</th>
                            <td class="px-3 py-2">{{ $item->pegawai?->nama ?? 'Pegawai tidak tersedia' }}</td>
                            <td class="px-3 py-2">{{ $item->spt?->tujuan_1 }}</td>
                            <td class="px-3 py-2">{{ $item->acuan_total }}</td>
                            <td class="px-3 py-2">{{ $item->realisasi?->real_total ?? '—' }}</td>
                            <td class="px-3 py-2">{{ $item->realisasi ? ucfirst($item->realisasi->status_verifikasi) : 'Belum diisi' }}</td>
                            <td class="px-3 py-2">
                                @if ($item->realisasi)
                                    <a href="{{ route('spt-realisasi.show', $item->realisasi) }}">Detail</a>
                                    @if ($item->realisasi->status_verifikasi === 'rejected')
                                        · <a href="{{ route('spt-realisasi.create', ['spt_pegawai_id' => $item->id]) }}">Kirim ulang</a>
                                    @endif
                                @else
                                    <a href="{{ route('spt-realisasi.create', ['spt_pegawai_id' => $item->id]) }}">Isi realisasi</a>
                                @endif
                            </td>
                        </tr>
                    @empty<tr><td colspan="7" class="px-3 py-4">Belum ada penugasan yang dapat diisi.</td></tr>@endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
