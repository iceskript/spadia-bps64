<form method="POST" action="{{ isset($jabatan) ? route('master.jabatan.update', $jabatan) : route('master.jabatan.store') }}" class="space-y-5">
    @csrf
    @isset($jabatan)
        @method('PUT')
    @endisset

    <div>
        <x-input-label for="nama" value="Nama jabatan *" />
        <x-text-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $jabatan->nama ?? '')" maxlength="255" required autofocus />
        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="golongan" value="Golongan" />
        <x-text-input id="golongan" name="golongan" type="text" class="mt-1 block w-full" :value="old('golongan', $jabatan->golongan ?? '')" maxlength="20" />
        <x-input-error :messages="$errors->get('golongan')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="eselon" value="Eselon" />
        <x-text-input id="eselon" name="eselon" type="text" class="mt-1 block w-full" :value="old('eselon', $jabatan->eselon ?? '')" maxlength="20" />
        <x-input-error :messages="$errors->get('eselon')" class="mt-2" />
    </div>
    <label for="is_active" class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $jabatan->is_active ?? true))>
        <span>Aktif</span>
    </label>
    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />

    <div class="flex items-center gap-3">
        <x-primary-button>{{ isset($jabatan) ? 'Simpan perubahan' : 'Simpan jabatan' }}</x-primary-button>
        <a href="{{ route('master.jabatan.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
    </div>
</form>
