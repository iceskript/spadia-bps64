<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Tarif Uang Harian</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <p><a href="{{ route('master.tarif-uh.create') }}">Tambah tarif UH</a></p>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar tarif uang harian</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Golongan</th><th scope="col" class="px-3 py-2">Dalam Daerah</th><th scope="col" class="px-3 py-2">Luar Daerah</th><th scope="col" class="px-3 py-2">Tujuan 1</th><th scope="col" class="px-3 py-2">Tujuan 2</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr><th scope="row" class="px-3 py-2">{{ $item->golongan }}</th><td class="px-3 py-2">{{ $item->dalam_daerah }}</td><td class="px-3 py-2">{{ $item->luar_daerah }}</td><td class="px-3 py-2">{{ $item->tujuan_1 }}</td><td class="px-3 py-2">{{ $item->tujuan_2 }}</td><td class="px-3 py-2"><a href="{{ route('master.tarif-uh.show', $item) }}">Detail</a> · <a href="{{ route('master.tarif-uh.edit', $item) }}">Ubah</a></td></tr>
                    @empty<tr><td colspan="6" class="px-3 py-4">Belum ada tarif UH.</td></tr>@endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
