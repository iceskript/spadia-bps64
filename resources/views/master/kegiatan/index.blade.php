<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Master Kegiatan</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <p><a href="{{ route('master.kegiatan.create') }}">Tambah kegiatan</a></p>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar kegiatan</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Kode</th><th scope="col" class="px-3 py-2">Nama</th><th scope="col" class="px-3 py-2">Tahun</th><th scope="col" class="px-3 py-2">Bagian</th><th scope="col" class="px-3 py-2">Pagu</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr><th scope="row" class="px-3 py-2">{{ $item->kode }}</th><td class="px-3 py-2">{{ $item->nama }}</td><td class="px-3 py-2">{{ $item->tahun }}</td><td class="px-3 py-2">{{ $item->bagian?->nama ?? '—' }}</td><td class="px-3 py-2">{{ $item->pagu }}</td><td class="px-3 py-2"><a href="{{ route('master.kegiatan.show', $item) }}">Detail</a> · <a href="{{ route('master.kegiatan.edit', $item) }}">Ubah</a></td></tr>
                    @empty<tr><td colspan="6" class="px-3 py-4">Belum ada data kegiatan.</td></tr>@endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
