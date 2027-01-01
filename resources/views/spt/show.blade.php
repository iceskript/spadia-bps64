<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">SPT {{ $spt->no_spt }}</h2></x-slot>
    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if (session('warning'))<p role="alert">{{ session('warning') }}</p>@endif
        @if ($errors->any())
            <div role="alert" aria-labelledby="spt-errors-heading">
                <h3 id="spt-errors-heading">Periksa kembali data berikut:</h3>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <p>
            <a href="{{ route('spt.index') }}">Kembali ke daftar SPT</a> ·
            <a href="{{ route('spt.edit', $spt) }}">Ubah SPT</a> ·
            <a href="{{ route('spt.generate-spt-docx', $spt) }}">Generate DOCX SPT</a>
        </p>
        <section aria-labelledby="spt-detail-heading" class="rounded-md bg-white p-4 shadow-sm">
            <h3 id="spt-detail-heading">Ringkasan perjalanan</h3>
            <dl>
                <dt>Nomor SPT</dt><dd>{{ $spt->no_spt }}</dd>
                <dt>Kegiatan</dt><dd>{{ $spt->kegiatan?->kode }} — {{ $spt->kegiatan?->nama }}</dd>
                <dt>Kategori dinas</dt><dd>{{ $spt->kategori_dinas }}</dd>
                <dt>Tujuan</dt><dd>{{ $spt->tujuan_1 }}{{ $spt->tujuan_2 ? ' / '.$spt->tujuan_2 : '' }}{{ $spt->tujuan_dalam_daerah ? ' / '.$spt->tujuan_dalam_daerah : '' }}</dd>
                <dt>Tanggal</dt><dd>{{ $spt->dari_tanggal->format('d-m-Y') }} – {{ $spt->sampai_tanggal->format('d-m-Y') }} ({{ $spt->lama }} hari)</dd>
                <dt>Status</dt><dd>{{ ucfirst($spt->status_spt) }}</dd>
            </dl>
            <form action="{{ route('spt.set-status', $spt) }}" method="POST" aria-labelledby="spt-status-heading">
                @csrf
                <h4 id="spt-status-heading">Ubah status SPT</h4>
                <input type="hidden" name="status_spt" value="{{ $spt->status_spt === 'panjar' ? 'rampung' : 'panjar' }}">
                <button type="submit">Ubah ke {{ $spt->status_spt === 'panjar' ? 'rampung' : 'panjar' }}</button>
            </form>
            <form action="{{ route('spt.destroy', $spt) }}" method="POST" aria-labelledby="delete-spt-heading">
                @csrf
                @method('DELETE')
                <h4 id="delete-spt-heading">Hapus SPT</h4>
                <button type="submit">Hapus SPT (soft delete)</button>
            </form>
        </section>

        <section aria-labelledby="spt-pejabat-heading" class="rounded-md bg-white p-4 shadow-sm">
            <h3 id="spt-pejabat-heading">Snapshot pejabat penandatangan</h3>
            <ul>
                @forelse ($spt->sptPejabat as $pejabat)
                    <li>{{ $pejabat->urutan }}. {{ $pejabat->sebagai }} — {{ $pejabat->pejabatTtd?->pegawai?->nama ?? 'Pejabat tidak tersedia' }}</li>
                @empty
                    <li>Belum ada pejabat TTD aktif pada tanggal perjalanan.</li>
                @endforelse
            </ul>
        </section>

        <section aria-labelledby="spt-pegawai-heading" class="space-y-4 rounded-md bg-white p-4 shadow-sm">
            <h3 id="spt-pegawai-heading">Pegawai yang ditugaskan</h3>
            <form action="{{ route('spt-pegawai.store') }}" method="POST" aria-labelledby="set-pegawai-heading">
                @csrf
                <input type="hidden" name="spt_id" value="{{ $spt->id }}">
                <fieldset class="space-y-3">
                    <legend id="set-pegawai-heading">Set pegawai dan hitung acuan biaya</legend>
                    <div>
                        <label for="pegawai-search">Cari pegawai berdasarkan NIP atau nama</label>
                        <input id="pegawai-search" type="search" data-pegawai-search autocomplete="off" aria-controls="pegawai_id">
                    </div>
                    <div>
                        <label for="pegawai_id">Pegawai <span aria-hidden="true">*</span></label>
                        <select id="pegawai_id" name="pegawai_id" required>
                            <option value="">Pilih pegawai</option>
                            @foreach ($pegawais as $pegawai)
                                <option value="{{ $pegawai->id }}" data-pegawai-option>{{ $pegawai->nip }} — {{ $pegawai->nama }} ({{ $pegawai->golongan }})</option>
                            @endforeach
                        </select>
                        @error('pegawai_id')<p role="alert">{{ $message }}</p>@enderror
                    </div>
                    @if ($spt->tujuan_2)
                        <p>Perjalanan mencakup dua tujuan. Masukkan pembagian hari dengan total {{ $spt->lama }} hari.</p>
                        <div>
                            <label for="hari_tujuan_1">Hari di tujuan 1</label>
                            <input id="hari_tujuan_1" name="hari_tujuan_1" type="number" min="0" max="{{ $spt->lama }}" value="{{ old('hari_tujuan_1') }}" required>
                            @error('hari_tujuan_1')<p role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="hari_tujuan_2">Hari di tujuan 2</label>
                            <input id="hari_tujuan_2" name="hari_tujuan_2" type="number" min="0" max="{{ $spt->lama }}" value="{{ old('hari_tujuan_2') }}" required>
                            @error('hari_tujuan_2')<p role="alert">{{ $message }}</p>@enderror
                        </div>
                    @endif
                    <div>
                        <label for="provinsi_tujuan">Provinsi untuk acuan hotel per malam</label>
                        <select id="provinsi_tujuan" name="provinsi_tujuan">
                            <option value="">Tidak dipilih</option>
                            @foreach ($provinces as $province)
                                <option value="{{ $province }}" @selected(old('provinsi_tujuan') === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                        @error('provinsi_tujuan')<p role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tarif_tiket_id">Tarif tiket pesawat (opsional)</label>
                        <select id="tarif_tiket_id" name="tarif_tiket_id">
                            <option value="">Tidak ada tarif tiket</option>
                            @foreach ($tarifTiket as $tarif)
                                <option value="{{ $tarif->id }}">{{ $tarif->rute }} — {{ $tarif->tarif }}</option>
                            @endforeach
                        </select>
                    </div>
                    @foreach ([
                        'darat' => ['Tarif transport darat', $tarifDarat],
                        'bandara' => ['Tarif transport bandara', $tarifBandara],
                    ] as $jenis => [$label, $tarifs])
                        <div>
                            <label for="tarif_{{ $jenis }}_id">{{ $label }} (opsional)</label>
                            <select id="tarif_{{ $jenis }}_id" name="tarif_{{ $jenis }}_id">
                                <option value="">Tidak ada tarif</option>
                                @foreach ($tarifs as $tarif)
                                    <option value="{{ $tarif->id }}">{{ $tarif->rute }} — {{ $tarif->tarif }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    @error('tarif_transport')<p role="alert">{{ $message }}</p>@enderror
                    <button type="submit">Tambahkan pegawai</button>
                </fieldset>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <caption class="sr-only">Daftar pegawai dan acuan biaya pada SPT</caption>
                    <thead><tr><th scope="col" class="px-3 py-2">Pegawai</th><th scope="col" class="px-3 py-2">Golongan / jabatan</th><th scope="col" class="px-3 py-2">Total acuan</th><th scope="col" class="px-3 py-2">Realisasi</th><th scope="col" class="px-3 py-2">Aksi</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($spt->sptPegawai as $assigned)
                            <tr>
                                <th scope="row" class="px-3 py-2">{{ $assigned->nomor_urut }}. {{ $assigned->pegawai?->nama ?? 'Pegawai tidak tersedia' }} ({{ $assigned->pegawai?->nip }})</th>
                                <td class="px-3 py-2">{{ $assigned->golongan }} / {{ $assigned->jabatan }}</td>
                                <td class="px-3 py-2">{{ $assigned->acuan_total }}</td>
                                <td class="px-3 py-2">
                                    @if ($assigned->realisasi)
                                        <a href="{{ route('spt-realisasi.show', $assigned->realisasi) }}">{{ ucfirst($assigned->realisasi->status_verifikasi) }}</a>
                                    @else
                                        Belum diisi
                                    @endif
                                </td>
                                <td class="px-3 py-2">
                                    <details>
                                        <summary>Ubah acuan biaya</summary>
                                        <form action="{{ route('spt-pegawai.update', $assigned) }}" method="POST" aria-label="Ubah acuan biaya {{ $assigned->pegawai?->nama }}">
                                            @csrf
                                            @method('PUT')
                                            @foreach ([
                                                'acuan_tiket_pesawat' => 'Tiket pesawat',
                                                'acuan_uh' => 'Uang harian',
                                                'acuan_uh_tujuan_1' => 'Uang harian tujuan 1',
                                                'acuan_uh_tujuan_2' => 'Uang harian tujuan 2',
                                                'acuan_diklat' => 'Diklat',
                                                'acuan_hotel_per_malam' => 'Hotel per malam',
                                                'acuan_transport_darat' => 'Transport darat',
                                                'acuan_transport_bandara' => 'Transport bandara',
                                            ] as $field => $label)
                                                <div>
                                                    <label for="{{ $field }}_{{ $assigned->id }}">{{ $label }}</label>
                                                    <input id="{{ $field }}_{{ $assigned->id }}" name="{{ $field }}" type="number" min="0" step="0.01" value="{{ $assigned->{$field} }}" required>
                                                </div>
                                            @endforeach
                                            <label for="keterangan_{{ $assigned->id }}">Keterangan</label>
                                            <textarea id="keterangan_{{ $assigned->id }}" name="keterangan">{{ $assigned->keterangan }}</textarea>
                                            <button type="submit">Simpan acuan</button>
                                        </form>
                                    </details>
                                    <form action="{{ route('spt-pegawai.destroy', $assigned) }}" method="POST" aria-label="Hapus {{ $assigned->pegawai?->nama }} dari SPT">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Hapus dari SPT</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-3 py-4">Belum ada pegawai pada SPT ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</x-app-layout>
