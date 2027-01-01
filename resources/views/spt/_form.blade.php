<form action="{{ $spt->exists ? route('spt.update', $spt) : route('spt.store') }}" method="POST" aria-labelledby="spt-form-heading">
    @csrf
    @if ($spt->exists)
        @method('PUT')
    @endif
    <h3 id="spt-form-heading">{{ $spt->exists ? 'Ubah data SPT' : 'Data SPT' }}</h3>
    <div>
        <label for="kegiatan_id">Kegiatan <span aria-hidden="true">*</span></label>
        <select id="kegiatan_id" name="kegiatan_id" required>
            <option value="">Pilih kegiatan</option>
            @foreach ($kegiatans as $kegiatan)
                <option value="{{ $kegiatan->id }}" @selected(old('kegiatan_id', $spt->kegiatan_id) == $kegiatan->id)>
                    {{ $kegiatan->kode }} — {{ $kegiatan->nama }} ({{ $kegiatan->tahun }})
                </option>
            @endforeach
        </select>
        @error('kegiatan_id')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="kategori_dinas">Kategori dinas <span aria-hidden="true">*</span></label>
        <input id="kategori_dinas" name="kategori_dinas" maxlength="50" value="{{ old('kategori_dinas', $spt->kategori_dinas) }}" aria-describedby="kategori-help" required>
        <p id="kategori-help">Isi kategori dinas; untuk acuan uang harian dalam daerah, isi kategori yang memuat kata “dalam”.</p>
        @error('kategori_dinas')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tujuan_1">Tujuan 1 <span aria-hidden="true">*</span></label>
        <input id="tujuan_1" name="tujuan_1" maxlength="255" value="{{ old('tujuan_1', $spt->tujuan_1) }}" required>
        @error('tujuan_1')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tujuan_2">Tujuan 2</label>
        <input id="tujuan_2" name="tujuan_2" maxlength="255" value="{{ old('tujuan_2', $spt->tujuan_2) }}">
        @error('tujuan_2')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="tujuan_dalam_daerah">Tujuan dalam daerah</label>
        <input id="tujuan_dalam_daerah" name="tujuan_dalam_daerah" maxlength="255" value="{{ old('tujuan_dalam_daerah', $spt->tujuan_dalam_daerah) }}">
        @error('tujuan_dalam_daerah')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="dari_tanggal">Dari tanggal <span aria-hidden="true">*</span></label>
        <input id="dari_tanggal" name="dari_tanggal" type="date" value="{{ old('dari_tanggal', $spt->dari_tanggal?->format('Y-m-d')) }}" data-spt-start required>
        @error('dari_tanggal')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="sampai_tanggal">Sampai tanggal <span aria-hidden="true">*</span></label>
        <input id="sampai_tanggal" name="sampai_tanggal" type="date" value="{{ old('sampai_tanggal', $spt->sampai_tanggal?->format('Y-m-d')) }}" data-spt-end required>
        @error('sampai_tanggal')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <p>Lama perjalanan: <output data-spt-duration aria-live="polite">{{ $spt->exists ? $spt->lama.' hari' : '—' }}</output></p>
    <div>
        <fieldset>
            <legend>Status SPT</legend>
            @foreach (['panjar' => 'Panjar', 'rampung' => 'Rampung'] as $value => $label)
                <label>
                    <input type="radio" name="status_spt" value="{{ $value }}" @checked(old('status_spt', $spt->status_spt ?? 'panjar') === $value) required>
                    {{ $label }}
                </label>
            @endforeach
        </fieldset>
        @error('status_spt')<p role="alert">{{ $message }}</p>@enderror
    </div>
    <button type="submit">{{ $spt->exists ? 'Simpan perubahan' : 'Buat SPT' }}</button>
</form>
