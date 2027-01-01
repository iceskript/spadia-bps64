<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Tarif Transportasi</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <p><a href="{{ route('master.tarif-transport.create') }}">Tambah tarif transportasi</a></p>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar tarif transportasi</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Jenis</th><th scope="col" class="px-3 py-2">Rute</th><th scope="col" class="px-3 py-2">Tarif</th><th scope="col" class="px-3 py-2">Keterangan</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr><th scope="row" class="px-3 py-2">{{ $item->jenis }}</th><td class="px-3 py-2">{{ $item->rute }}</td><td class="px-3 py-2">{{ $item->tarif }}</td><td class="px-3 py-2">{{ $item->keterangan ?: '—' }}</td><td class="px-3 py-2"><a href="{{ route('master.tarif-transport.show', $item) }}">Detail</a> · <a href="{{ route('master.tarif-transport.edit', $item) }}">Ubah</a></td></tr>
                    @empty<tr><td colspan="5" class="px-3 py-4">Belum ada tarif transportasi.</td></tr>@endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
