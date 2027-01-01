<form method="POST" action="{{ isset($bagian) ? route('master.bagian.update', $bagian) : route('master.bagian.store') }}" class="space-y-5">
    @csrf
    @isset($bagian)
        @method('PUT')
    @endisset

    <div>
        <x-input-label for="nama" value="Nama bagian *" />
        <x-text-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $bagian->nama ?? '')" maxlength="255" required autofocus />
        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="kode" value="Kode *" />
        <x-text-input id="kode" name="kode" type="text" class="mt-1 block w-full" :value="old('kode', $bagian->kode ?? '')" maxlength="50" required />
        <x-input-error :messages="$errors->get('kode')" class="mt-2" />
    </div>

    <label for="is_active" class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $bagian->is_active ?? true))>
        <span>Aktif</span>
    </label>
    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />

    <div class="flex items-center gap-3">
        <x-primary-button>{{ isset($bagian) ? 'Simpan perubahan' : 'Simpan bagian' }}</x-primary-button>
        <a href="{{ route('master.bagian.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
    </div>
</form>
