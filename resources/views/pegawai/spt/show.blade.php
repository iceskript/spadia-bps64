<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Detail SPT</h2></x-slot>
    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" aria-labelledby="pegawai-spt-errors-heading">
                <h3 id="pegawai-spt-errors-heading">Periksa kembali data berikut:</h3>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p><a href="{{ route('pegawai.spt.index') }}">Kembali ke daftar SPT</a></p>

        <section class="space-y-2 rounded-md bg-white p-4 shadow-sm" aria-labelledby="spt-details-heading">
            <h3 id="spt-details-heading" class="font-semibold">{{ $sptPegawai->spt->no_spt }}</h3>
            <dl class="grid gap-3 sm:grid-cols-2">
                <div><dt class="font-medium">Kategori dinas</dt><dd>{{ $sptPegawai->spt->kategori_dinas }}</dd></div>
                <div><dt class="font-medium">Status SPT</dt><dd>{{ ucfirst($sptPegawai->spt->status_spt) }}</dd></div>
                <div><dt class="font-medium">Tanggal perjalanan</dt><dd>{{ $sptPegawai->spt->dari_tanggal->format('d-m-Y') }} – {{ $sptPegawai->spt->sampai_tanggal->format('d-m-Y') }}</dd></div>
                <div><dt class="font-medium">Lama perjalanan</dt><dd>{{ $sptPegawai->spt->lama }} hari</dd></div>
                <div><dt class="font-medium">Tujuan 1</dt><dd>{{ $sptPegawai->spt->tujuan_1 }}</dd></div>
                <div><dt class="font-medium">Tujuan 2</dt><dd>{{ $sptPegawai->spt->tujuan_2 ?: '—' }}</dd></div>
                <div><dt class="font-medium">Tujuan dalam daerah</dt><dd>{{ $sptPegawai->spt->tujuan_dalam_daerah ?: '—' }}</dd></div>
            </dl>
        </section>

        @php
            $components = [
                'Tiket pesawat' => ['acuan_tiket_pesawat', 'real_tiket_pesawat'],
                'Uang harian' => ['acuan_uh', 'real_uh'],
                'Uang harian tujuan 1' => ['acuan_uh_tujuan_1', 'real_uh_tujuan_1'],
                'Uang harian tujuan 2' => ['acuan_uh_tujuan_2', 'real_uh_tujuan_2'],
                'Diklat' => ['acuan_diklat', 'real_diklat'],
                'Hotel per malam' => ['acuan_hotel_per_malam', 'real_hotel_per_malam'],
                'Transport darat' => ['acuan_transport_darat', 'real_transport_darat'],
                'Transport bandara' => ['acuan_transport_bandara', 'real_transport_bandara'],
            ];
            $realisasi = $sptPegawai->realisasi;
        @endphp

        <section class="space-y-3 rounded-md bg-white p-4 shadow-sm" aria-labelledby="cost-comparison-heading">
            <h3 id="cost-comparison-heading" class="font-semibold">Acuan biaya dan realisasi</h3>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="cost-table-caption">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <caption id="cost-table-caption" class="pb-2 text-left">Perbandingan komponen biaya</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="px-3 py-2">Komponen</th>
                            <th scope="col" class="px-3 py-2">Acuan</th>
                            <th scope="col" class="px-3 py-2">Realisasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($components as $label => [$acuanField, $realField])
                            <tr>
                                <th scope="row" class="px-3 py-2">{{ $label }}</th>
                                <td class="px-3 py-2">{{ $sptPegawai->{$acuanField} }}</td>
                                <td class="px-3 py-2">{{ $realisasi?->{$realField} ?? '—' }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <th scope="row" class="px-3 py-2">Total</th>
                            <td class="px-3 py-2">{{ $sptPegawai->acuan_total }}</td>
                            <td class="px-3 py-2">{{ $realisasi?->real_total ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p>Status verifikasi: {{ $realisasi ? ucfirst($realisasi->status_verifikasi) : 'Belum diisi' }}</p>
            @if ($realisasi?->selisih_total !== null)
                <p>Selisih total: {{ $realisasi->selisih_total }}</p>
            @endif
            @if ($realisasi?->catatan_verifikasi)
                <p>Catatan verifikasi: {{ $realisasi->catatan_verifikasi }}</p>
            @endif
        </section>

        @if (! $realisasi || $realisasi->status_verifikasi !== 'approved')
            <section class="space-y-4 rounded-md bg-white p-4 shadow-sm" aria-labelledby="realization-form-heading">
                <h3 id="realization-form-heading" class="font-semibold">Isi realisasi</h3>
                <p>Nilai awal setiap komponen mengikuti acuan. Isi alasan jika ada komponen yang melebihi acuan.</p>
                <form action="{{ route('pegawai.spt.realisasi', $sptPegawai) }}" method="POST" class="space-y-4">
                    @csrf
                    <fieldset class="grid gap-4 sm:grid-cols-2">
                        <legend class="mb-2 font-medium">Jumlah realisasi</legend>
                        @foreach ($components as $label => [$acuanField, $realField])
                            <div>
                                <label for="{{ $realField }}" class="block">{{ $label }}</label>
                                <input id="{{ $realField }}" name="{{ $realField }}" type="number" min="0" max="9999999999999.99" step="0.01"
                                    value="{{ old($realField, $realisasi?->{$realField} ?? $sptPegawai->{$acuanField}) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300">
                                @error($realField)<p role="alert">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </fieldset>
                    <div>
                        <label for="alasan_melebihi_standar" class="block">Alasan melebihi acuan</label>
                        <textarea id="alasan_melebihi_standar" name="alasan_melebihi_standar" class="mt-1 block w-full rounded-md border-gray-300">{{ old('alasan_melebihi_standar', $realisasi?->alasan_melebihi_standar) }}</textarea>
                        @error('alasan_melebihi_standar')<p role="alert">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-white">Kirim realisasi</button>
                </form>
            </section>
        @else
            <p>Realisasi yang telah disetujui tidak dapat diubah.</p>
        @endif

        <section class="space-y-3 rounded-md bg-white p-4 shadow-sm" aria-labelledby="attachments-heading">
            <h3 id="attachments-heading" class="font-semibold">Bukti perjalanan</h3>
            <h4 class="font-medium">Bukti yang terlampir pada SPT</h4>
            <ul>
                @forelse ($sptPegawai->spt->attachments as $attachment)
                    <li>
                        <span>{{ $attachment->file_name }}</span>
                        - {{ $attachment->file_type }} ({{ $attachment->size }} byte)
                    </li>
                @empty
                    <li>Belum ada file bukti pada SPT.</li>
                @endforelse
            </ul>

            <h4 class="font-medium">Bukti yang Anda unggah</h4>
            <ul>
                @forelse ($sptPegawai->attachments as $attachment)
                    <li>
                        <span>{{ $attachment->file_name }}</span>
                        - {{ $attachment->file_type }} ({{ $attachment->size }} byte)
                        <form action="{{ route('pegawai.bukti.destroy', $attachment) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus bukti {{ $attachment->file_name }}"
                                class="ml-2 rounded-md border px-3 py-1">Hapus</button>
                        </form>
                    </li>
                @empty
                    <li>Belum ada bukti yang Anda unggah.</li>
                @endforelse
            </ul>

            <form action="{{ route('pegawai.spt.bukti.store', $sptPegawai) }}" method="POST" enctype="multipart/form-data"
                aria-labelledby="upload-attachment-heading" class="space-y-3 border-t pt-4">
                @csrf
                <h4 id="upload-attachment-heading" class="font-medium">Upload bukti baru</h4>
                <div>
                    <label for="file_type" class="block">Jenis bukti</label>
                    <select id="file_type" name="file_type" required aria-invalid="{{ $errors->has('file_type') ? 'true' : 'false' }}"
                        aria-describedby="{{ $errors->has('file_type') ? 'file-type-error' : '' }}"
                        class="mt-1 block w-full rounded-md border-gray-300">
                        <option value="">Pilih jenis bukti</option>
                        <option value="bukti_spt" @selected(old('file_type') === 'bukti_spt')>Bukti SPT</option>
                        <option value="foto_kegiatan" @selected(old('file_type') === 'foto_kegiatan')>Foto kegiatan</option>
                        <option value="bill_hotel" @selected(old('file_type') === 'bill_hotel')>Tagihan hotel</option>
                        <option value="tiket" @selected(old('file_type') === 'tiket')>Tiket</option>
                        <option value="berkas_lain" @selected(old('file_type') === 'berkas_lain')>Berkas lain</option>
                    </select>
                    @error('file_type')
                        <p id="file-type-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="file" class="block">File bukti</label>
                    <input id="file" name="file" type="file" accept=".jpg,.jpeg,.pdf,.png,.doc,.docx" required
                        aria-invalid="{{ $errors->has('file') ? 'true' : 'false' }}"
                        aria-describedby="file-help{{ $errors->has('file') ? ' file-error' : '' }}" class="mt-1 block w-full">
                    <p id="file-help" class="mt-1 text-sm text-gray-600">Format JPG, JPEG, PDF, PNG, DOC, atau DOCX; maksimal 5 MB.</p>
                    @error('file')
                        <p id="file-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-white">Upload bukti</button>
            </form>
        </section>

        <section x-data="{
            konten: @js(old('konten', $laporan?->konten ?? '')),
            aiGenerated: @js((bool) old('ai_generated', $laporan?->ai_generated ?? false)),
            loading: false,
            error: '',
            status: '',
            async generate() {
                this.loading = true;
                this.error = '';
                this.status = '';

                try {
                    const response = await fetch(@js(route('pegawai.laporan.generate-ai')), {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @js(csrf_token()),
                        },
                        body: JSON.stringify({ spt_pegawai_id: @js($sptPegawai->getKey()) }),
                    });
                    const result = await response.json();

                    if (!response.ok || typeof result.konten !== 'string') {
                        throw new Error(result.error || 'Bantuan AI gagal membuat draf laporan.');
                    }

                    this.konten = result.konten;
                    this.aiGenerated = true;
                    this.status = 'Draf laporan berhasil dibuat. Periksa dan sesuaikan sebelum disimpan.';
                    this.$nextTick(() => this.$refs.konten.focus());
                } catch {
                    this.error = 'Bantuan AI tidak tersedia. Silakan coba lagi atau isi laporan secara manual.';
                } finally {
                    this.loading = false;
                }
            },
        }" :aria-busy="loading ? 'true' : 'false'"
            class="space-y-4 rounded-md bg-white p-4 shadow-sm" aria-labelledby="pegawai-report-heading">
            <h3 id="pegawai-report-heading" class="font-semibold">Isi laporan perjalanan dinas</h3>
            <form action="{{ route('pegawai.spt.laporan.store', $sptPegawai) }}" method="POST"
                aria-labelledby="pegawai-report-heading" class="space-y-4">
                @csrf
                <input type="hidden" name="ai_generated" :value="aiGenerated ? '1' : '0'">
                <div>
                    <label for="konten-laporan" class="block">Isi laporan</label>
                    <textarea id="konten-laporan" name="konten" rows="8" required minlength="50"
                        aria-describedby="konten-laporan-help{{ $errors->has('konten') ? ' konten-laporan-error' : '' }}"
                        aria-invalid="{{ $errors->has('konten') ? 'true' : 'false' }}"
                        x-model="konten" x-ref="konten"
                        class="mt-1 block w-full rounded-md border-gray-300">{{ old('konten', $laporan?->konten ?? '') }}</textarea>
                    <p id="konten-laporan-help" class="mt-1 text-sm text-gray-600">Minimal 50 karakter. Periksa draf dan sesuaikan dengan kegiatan yang benar-benar dilaksanakan.</p>
                    @error('konten')
                        <p id="konten-laporan-error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <p class="text-sm text-gray-600">
                    Saat meminta bantuan AI, tujuan, nama kegiatan, lama perjalanan, dan nama pegawai dikirim ke Google Gemini untuk membuat draf.
                </p>
                <div class="flex flex-wrap gap-3">
                    <button type="button" x-on:click="generate" x-bind:disabled="loading"
                        class="rounded-md border px-4 py-2">
                        <span x-text="loading ? 'Membuat draf...' : 'Bantuan AI'"></span>
                    </button>
                    <button type="submit" class="rounded-md bg-gray-800 px-4 py-2 text-white">Simpan Laporan</button>
                </div>
                <p x-show="status" x-text="status" role="status" aria-live="polite"></p>
                <p x-show="error" x-text="error" role="alert" aria-live="assertive"></p>
            </form>
        </section>

        <section class="space-y-3 rounded-md bg-white p-4 shadow-sm" aria-labelledby="other-actions-heading">
            <h3 id="other-actions-heading" class="font-semibold">Laporan perjalanan</h3>
            @if ($laporan)
                <a href="{{ route('pegawai.spt.generate-laporan-docx', $sptPegawai) }}" class="inline-flex rounded-md bg-gray-800 px-4 py-2 text-white">
                    Generate DOCX Laporan
                </a>
            @else
                <p>Simpan laporan perjalanan dinas terlebih dahulu untuk membuat DOCX.</p>
            @endif
        </section>
    </div>
</x-app-layout>
