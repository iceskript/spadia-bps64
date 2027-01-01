<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Bagian</h2>
            <a href="{{ route('master.bagian.create') }}" class="inline-flex min-h-10 items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Tambah Bagian</a>
        </div>
    </x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</p>
            @endif
            <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="bagian-search-title">
                <h3 id="bagian-search-title" class="sr-only">Cari dan filter bagian</h3>
                <search>
                    <form method="GET" action="{{ route('master.bagian.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Cari nama atau kode</label>
                            <input id="search" name="search" type="search" value="{{ request('search') }}" class="block min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" autocomplete="off">
                        </div>
                        <div>
                            <label for="is_active" class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                            <select id="is_active" name="is_active" class="min-h-10 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Semua status</option>
                                <option value="1" @selected(request('is_active') === '1')>Aktif</option>
                                <option value="0" @selected(request('is_active') === '0')>Nonaktif</option>
                            </select>
                        </div>
                        <button type="submit" class="min-h-10 rounded-md border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Terapkan</button>
                        <a href="{{ route('master.bagian.index') }}" class="min-h-10 rounded-md px-3 py-2 text-center text-sm text-gray-600 underline">Reset</a>
                    </form>
                </search>
            </section>
            <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="bagian-table-title">
                <h3 id="bagian-table-title" class="mb-4 text-lg font-medium text-gray-900">Daftar Bagian</h3>
                <div tabindex="0" role="region" aria-label="Daftar bagian, dapat digulir horizontal" class="overflow-x-auto rounded-md border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">Daftar bagian organisasi</caption>
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-600">
                            <tr><th scope="col" class="px-4 py-3">Kode</th><th scope="col" class="px-4 py-3">Nama</th><th scope="col" class="px-4 py-3">Status</th><th scope="col" class="px-4 py-3">Aksi</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($bagian as $item)
                                <tr>
                                    <th scope="row" class="whitespace-nowrap px-4 py-3 text-left font-medium text-gray-900">{{ $item->kode }}</th>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->nama }}</td>
                                    <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <a class="font-medium text-indigo-700 underline" href="{{ route('master.bagian.edit', $item) }}">Ubah</a>
                                            <form method="POST" action="{{ route('master.bagian.destroy', $item) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="font-medium text-red-700 underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada data bagian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $bagian->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
