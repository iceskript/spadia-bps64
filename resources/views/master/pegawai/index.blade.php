<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Pegawai</h2>
            <a href="{{ route('master.pegawai.create') }}" class="inline-flex min-h-10 items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Tambah Pegawai</a>
        </div>
    </x-slot>
    <div class="py-8"><div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</p>@endif
        <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="pegawai-search-title">
            <h3 id="pegawai-search-title" class="sr-only">Cari dan filter pegawai</h3>
            <search><form method="GET" action="{{ route('master.pegawai.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                <div class="min-w-0 lg:col-span-2"><label for="search" class="mb-1 block text-sm font-medium text-gray-700">Cari NIP, nama, atau email</label><input id="search" name="search" type="search" value="{{ request('search') }}" class="block min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" autocomplete="off"></div>
                <div><label for="bagian_id" class="mb-1 block text-sm font-medium text-gray-700">Bagian</label><select id="bagian_id" name="bagian_id" class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="">Semua bagian</option>@foreach ($bagians as $item)<option value="{{ $item->id }}" @selected((string) request('bagian_id') === (string) $item->id)>{{ $item->nama }}</option>@endforeach</select></div>
                <div><label for="golongan" class="mb-1 block text-sm font-medium text-gray-700">Golongan</label><select id="golongan" name="golongan" class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="">Semua</option>@foreach ($golongans as $golongan)<option value="{{ $golongan }}" @selected(request('golongan') === $golongan)>{{ $golongan }}</option>@endforeach</select></div>
                <div><label for="is_active" class="mb-1 block text-sm font-medium text-gray-700">Status</label><select id="is_active" name="is_active" class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="">Semua</option><option value="1" @selected(request('is_active') === '1')>Aktif</option><option value="0" @selected(request('is_active') === '0')>Nonaktif</option></select></div>
                <div class="flex gap-2 lg:col-span-5"><button type="submit" class="min-h-10 rounded-md border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Terapkan filter</button><a href="{{ route('master.pegawai.index') }}" class="min-h-10 rounded-md px-3 py-2 text-sm text-gray-600 underline">Reset</a></div>
            </form></search>
        </section>
        <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="pegawai-table-title">
            <h3 id="pegawai-table-title" class="mb-4 text-lg font-medium text-gray-900">Daftar Pegawai</h3>
            <div tabindex="0" role="region" aria-label="Daftar pegawai, dapat digulir horizontal" class="overflow-x-auto rounded-md border border-gray-200"><table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Daftar pegawai organisasi</caption><thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-600"><tr><th scope="col" class="px-4 py-3">NIP</th><th scope="col" class="px-4 py-3">Nama</th><th scope="col" class="px-4 py-3">Bagian</th><th scope="col" class="px-4 py-3">Jabatan</th><th scope="col" class="px-4 py-3">Golongan</th><th scope="col" class="px-4 py-3">Status</th><th scope="col" class="px-4 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($pegawai as $item)
                        <tr><th scope="row" class="whitespace-nowrap px-4 py-3 text-left font-medium text-gray-900">{{ $item->nip }}</th><td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->nama }}</td><td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->bagian?->nama ?: '—' }}</td><td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->jabatan?->nama ?: '—' }}</td><td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->golongan }}</td><td class="whitespace-nowrap px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3"><div class="flex items-center gap-3"><a class="font-medium text-indigo-700 underline" href="{{ route('master.pegawai.edit', $item) }}">Ubah</a><form method="POST" action="{{ route('master.pegawai.destroy', $item) }}">@csrf @method('DELETE')<button type="submit" class="font-medium text-red-700 underline">Hapus</button></form></div></td>
                        </tr>
                    @empty<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Belum ada data pegawai.</td></tr>@endforelse
                </tbody>
            </table></div>
            <div class="mt-4">{{ $pegawai->links() }}</div>
        </section>
    </div></div>
</x-app-layout>
