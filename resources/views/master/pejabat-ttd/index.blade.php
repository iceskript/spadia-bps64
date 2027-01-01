<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Pejabat Penandatangan</h2></x-slot>
    <div class="py-8"><div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status" class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</p>@endif

        <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="pejabat-form-title">
            <h3 id="pejabat-form-title" class="mb-5 text-lg font-medium text-gray-900">{{ $editPejabatTtd ? 'Ubah penugasan pejabat' : 'Tambah pejabat penandatangan' }}</h3>
            <form method="POST" action="{{ $editPejabatTtd ? route('master.pejabat-ttd.update', $editPejabatTtd) : route('master.pejabat-ttd.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                @if ($editPejabatTtd) @method('PUT') @endif
                <div>
                    <label for="pegawai_id" class="mb-1 block text-sm font-medium text-gray-700">Pegawai *</label>
                    <select id="pegawai_id" name="pegawai_id" required class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-invalid="{{ $errors->has('pegawai_id') ? 'true' : 'false' }}">
                        <option value="">Pilih pegawai</option>
                        @foreach ($pegawais as $item)
                            <option value="{{ $item->id }}" @selected((string) old('pegawai_id', $editPejabatTtd->pegawai_id ?? '') === (string) $item->id)>{{ $item->nama }} — {{ $item->nip }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('pegawai_id')" class="mt-2" />
                </div>
                <div>
                    <label for="sebagai" class="mb-1 block text-sm font-medium text-gray-700">Sebagai *</label>
                    <select id="sebagai" name="sebagai" required class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-invalid="{{ $errors->has('sebagai') ? 'true' : 'false' }}">
                        <option value="">Pilih peran</option>
                        @foreach ($peran as $role)
                            <option value="{{ $role }}" @selected(old('sebagai', $editPejabatTtd->sebagai ?? '') === $role)>{{ str_replace('_', ' ', ucfirst($role)) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('sebagai')" class="mt-2" />
                </div>
                <div>
                    <label for="dari_tanggal" class="mb-1 block text-sm font-medium text-gray-700">Dari tanggal *</label>
                    <input id="dari_tanggal" name="dari_tanggal" type="date" required value="{{ old('dari_tanggal', $editPejabatTtd?->dari_tanggal?->format('Y-m-d')) }}" class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-invalid="{{ $errors->has('dari_tanggal') ? 'true' : 'false' }}">
                    <x-input-error :messages="$errors->get('dari_tanggal')" class="mt-2" />
                </div>
                <div>
                    <label for="sampai_tanggal" class="mb-1 block text-sm font-medium text-gray-700">Sampai tanggal *</label>
                    <input id="sampai_tanggal" name="sampai_tanggal" type="date" required value="{{ old('sampai_tanggal', $editPejabatTtd?->sampai_tanggal?->format('Y-m-d')) }}" class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-invalid="{{ $errors->has('sampai_tanggal') ? 'true' : 'false' }}">
                    <x-input-error :messages="$errors->get('sampai_tanggal')" class="mt-2" />
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="ket" class="mb-1 block text-sm font-medium text-gray-700">Keterangan</label>
                    <input id="ket" name="ket" type="text" maxlength="255" value="{{ old('ket', $editPejabatTtd->ket ?? '') }}" class="min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-invalid="{{ $errors->has('ket') ? 'true' : 'false' }}">
                    <x-input-error :messages="$errors->get('ket')" class="mt-2" />
                </div>
                <div class="flex items-center gap-3 sm:col-span-2 lg:col-span-3">
                    <x-primary-button>{{ $editPejabatTtd ? 'Simpan perubahan' : 'Tambah pejabat' }}</x-primary-button>
                    @if ($editPejabatTtd)<a href="{{ route('master.pejabat-ttd.index') }}" class="text-sm text-gray-600 underline">Batal</a>@endif
                </div>
            </form>
        </section>

        <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="pejabat-search-title">
            <h3 id="pejabat-search-title" class="sr-only">Cari dan filter pejabat</h3>
            <search>
                <form method="GET" action="{{ route('master.pejabat-ttd.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1"><label for="search" class="mb-1 block text-sm font-medium text-gray-700">Cari nama atau NIP</label><input id="search" name="search" type="search" value="{{ request('search') }}" class="block min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" autocomplete="off"></div>
                    <div><label for="filter_sebagai" class="mb-1 block text-sm font-medium text-gray-700">Peran</label><select id="filter_sebagai" name="sebagai" class="min-h-10 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"><option value="">Semua peran</option>@foreach ($peran as $role)<option value="{{ $role }}" @selected(request('sebagai') === $role)>{{ str_replace('_', ' ', ucfirst($role)) }}</option>@endforeach</select></div>
                    <button type="submit" class="min-h-10 rounded-md border border-gray-300 px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">Terapkan</button>
                    <a href="{{ route('master.pejabat-ttd.index') }}" class="min-h-10 rounded-md px-3 py-2 text-center text-sm text-gray-600 underline">Reset</a>
                </form>
            </search>
        </section>

        <section class="rounded-lg bg-white p-5 shadow-sm" aria-labelledby="pejabat-table-title">
            <h3 id="pejabat-table-title" class="mb-4 text-lg font-medium text-gray-900">Riwayat pejabat penandatangan</h3>
            <div tabindex="0" role="region" aria-label="Riwayat pejabat penandatangan, dapat digulir horizontal" class="overflow-x-auto rounded-md border border-gray-200"><table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Daftar periode penugasan pejabat penandatangan</caption>
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-600"><tr><th scope="col" class="px-4 py-3">Peran</th><th scope="col" class="px-4 py-3">Pegawai</th><th scope="col" class="px-4 py-3">Periode</th><th scope="col" class="px-4 py-3">Keterangan</th><th scope="col" class="px-4 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($pejabatTtd as $item)
                        <tr><th scope="row" class="whitespace-nowrap px-4 py-3 text-left font-medium text-gray-900">{{ str_replace('_', ' ', ucfirst($item->sebagai)) }}</th><td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->pegawai?->nama ?? 'Pegawai tidak ditemukan' }}<span class="block text-xs text-gray-500">{{ $item->pegawai?->nip }}</span></td><td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $item->dari_tanggal->format('d/m/Y') }} – {{ $item->sampai_tanggal->format('d/m/Y') }}</td><td class="px-4 py-3 text-gray-700">{{ $item->ket ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><div class="flex items-center gap-3"><a class="font-medium text-indigo-700 underline" href="{{ route('master.pejabat-ttd.edit', $item) }}">Ubah</a><form method="POST" action="{{ route('master.pejabat-ttd.destroy', $item) }}">@csrf @method('DELETE')<button type="submit" class="font-medium text-red-700 underline">Hapus</button></form></div></td>
                        </tr>
                    @empty<tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada penugasan pejabat.</td></tr>@endforelse
                </tbody>
            </table></div>
            <div class="mt-4">{{ $pejabatTtd->links() }}</div>
        </section>
    </div></div>
</x-app-layout>
