<form method="POST" action="{{ isset($pegawai) ? route('master.pegawai.update', $pegawai) : route('master.pegawai.store') }}" class="space-y-5">
    @csrf
    @isset($pegawai) @method('PUT') @endisset
    <div>
        <x-input-label for="nip" value="NIP *" />
        <x-text-input id="nip" name="nip" type="text" class="mt-1 block w-full" :value="old('nip', $pegawai->nip ?? '')" maxlength="30" required autofocus />
        <x-input-error :messages="$errors->get('nip')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="nama" value="Nama lengkap *" />
        <x-text-input id="nama" name="nama" type="text" class="mt-1 block w-full" :value="old('nama', $pegawai->nama ?? '')" maxlength="255" required />
        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="golongan" value="Golongan *" />
            <x-text-input id="golongan" name="golongan" type="text" class="mt-1 block w-full" :value="old('golongan', $pegawai->golongan ?? '')" maxlength="20" required />
            <x-input-error :messages="$errors->get('golongan')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="eselon" value="Eselon" />
            <x-text-input id="eselon" name="eselon" type="text" class="mt-1 block w-full" :value="old('eselon', $pegawai->eselon ?? '')" maxlength="20" />
            <x-input-error :messages="$errors->get('eselon')" class="mt-2" />
        </div>
        <div>
            <label for="jabatan_id" class="block text-sm font-medium text-gray-700">Jabatan</label>
            <select id="jabatan_id" name="jabatan_id" class="mt-1 block min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Pilih jabatan</option>
                @foreach ($jabatans as $item)<option value="{{ $item->id }}" @selected((string) old('jabatan_id', $pegawai->jabatan_id ?? '') === (string) $item->id)>{{ $item->nama }}</option>@endforeach
            </select>
            <x-input-error :messages="$errors->get('jabatan_id')" class="mt-2" />
        </div>
        <div>
            <label for="bagian_id" class="block text-sm font-medium text-gray-700">Bagian</label>
            <select id="bagian_id" name="bagian_id" class="mt-1 block min-h-10 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Pilih bagian</option>
                @foreach ($bagians as $item)<option value="{{ $item->id }}" @selected((string) old('bagian_id', $pegawai->bagian_id ?? '') === (string) $item->id)>{{ $item->nama }}</option>@endforeach
            </select>
            <x-input-error :messages="$errors->get('bagian_id')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $pegawai->email ?? '')" maxlength="255" autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="no_hp" value="Nomor HP" />
            <x-text-input id="no_hp" name="no_hp" type="tel" class="mt-1 block w-full" :value="old('no_hp', $pegawai->no_hp ?? '')" maxlength="20" autocomplete="tel" />
            <x-input-error :messages="$errors->get('no_hp')" class="mt-2" />
        </div>
    </div>
    <label for="is_active" class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input id="is_active" name="is_active" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $pegawai->is_active ?? true))>
        <span>Aktif</span>
    </label>
    <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
    <div class="flex items-center gap-3">
        <x-primary-button>{{ isset($pegawai) ? 'Simpan perubahan' : 'Simpan pegawai' }}</x-primary-button>
        <a href="{{ route('master.pegawai.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
    </div>
</form>
