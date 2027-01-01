<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Isi realisasi SPT</h2></x-slot>
    <main class="mx-auto max-w-3xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        <p><a href="{{ route('spt-realisasi.index') }}">Kembali ke daftar realisasi</a></p>
        @if ($errors->any())
            <div role="alert" aria-labelledby="realisasi-errors-heading">
                <h3 id="realisasi-errors-heading">Periksa kembali data berikut:</h3>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form action="{{ route('spt-realisasi.store') }}" method="POST" aria-labelledby="realisasi-form-heading">
            @csrf
            <h3 id="realisasi-form-heading">Data realisasi</h3>
            <div>
                <label for="spt_pegawai_id">Penugasan SPT <span aria-hidden="true">*</span></label>
                <select id="spt_pegawai_id" name="spt_pegawai_id" required>
                    <option value="">Pilih penugasan</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((int) old('spt_pegawai_id', $selectedId) === $item->id)>
                            {{ $item->spt?->no_spt }} — {{ $item->pegawai?->nama }} — acuan {{ $item->acuan_total }}
                        </option>
                    @endforeach
                </select>
                @error('spt_pegawai_id')<p role="alert">{{ $message }}</p>@enderror
            </div>
            @php
                $fields = [
                    'real_tiket_pesawat' => ['Tiket pesawat', 'acuan_tiket_pesawat'],
                    'real_uh' => ['Uang harian', 'acuan_uh'],
                    'real_uh_tujuan_1' => ['Uang harian tujuan 1', 'acuan_uh_tujuan_1'],
                    'real_uh_tujuan_2' => ['Uang harian tujuan 2', 'acuan_uh_tujuan_2'],
                    'real_diklat' => ['Diklat', 'acuan_diklat'],
                    'real_hotel_per_malam' => ['Hotel per malam', 'acuan_hotel_per_malam'],
                    'real_transport_darat' => ['Transport darat', 'acuan_transport_darat'],
                    'real_transport_bandara' => ['Transport bandara', 'acuan_transport_bandara'],
                ];
            @endphp
            <fieldset>
                <legend>Jumlah realisasi; nilai awal mengikuti acuan saat ini</legend>
                @foreach ($fields as $field => [$label, $acuanField])
                    <div>
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" step="0.01"
                            value="{{ old($field, $selectedId ? (($items->firstWhere('id', $selectedId)?->realisasi?->{$field}) ?? $items->firstWhere('id', $selectedId)?->{$acuanField}) : '') }}">
                        @error($field)<p role="alert">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </fieldset>
            <div>
                <label for="alasan_melebihi_standar">Alasan jika realisasi melebihi acuan</label>
                <textarea id="alasan_melebihi_standar" name="alasan_melebihi_standar" aria-describedby="alasan-help">{{ old('alasan_melebihi_standar') }}</textarea>
                <p id="alasan-help">Wajib diisi jika salah satu realisasi lebih besar daripada acuannya.</p>
                @error('alasan_melebihi_standar')<p role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit">Kirim untuk verifikasi</button>
        </form>
    </main>
</x-app-layout>
