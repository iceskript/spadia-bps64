<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Tarif Hotel</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <p><a href="{{ route('master.tarif-hotel.create') }}">Tambah tarif hotel</a></p>
        <div class="overflow-x-auto rounded-md bg-white p-4 shadow-sm">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar tarif hotel</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Provinsi</th><th scope="col" class="px-3 py-2">Walkot/KDPRD</th><th scope="col" class="px-3 py-2">Eselon 2</th><th scope="col" class="px-3 py-2">Eselon 3</th><th scope="col" class="px-3 py-2">Eselon 4</th><th scope="col" class="px-3 py-2">Gol 4</th><th scope="col" class="px-3 py-2">Gol 3</th><th scope="col" class="px-3 py-2">Gol 2/1</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($items as $item)
                        <tr><th scope="row" class="px-3 py-2">{{ $item->provinsi }}</th><td class="px-3 py-2">{{ $item->walkot_kdprd }}</td><td class="px-3 py-2">{{ $item->eselon_2 }}</td><td class="px-3 py-2">{{ $item->eselon_3 }}</td><td class="px-3 py-2">{{ $item->eselon_4 }}</td><td class="px-3 py-2">{{ $item->gol_4 }}</td><td class="px-3 py-2">{{ $item->gol_3 }}</td><td class="px-3 py-2">{{ $item->gol_2_1 }}</td><td class="px-3 py-2"><a href="{{ route('master.tarif-hotel.show', $item) }}">Detail</a> · <a href="{{ route('master.tarif-hotel.edit', $item) }}">Ubah</a></td></tr>
                    @empty<tr><td colspan="9" class="px-3 py-4">Belum ada tarif hotel.</td></tr>@endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $items->links() }}</div>
        </div>
    </main>
</x-app-layout>
