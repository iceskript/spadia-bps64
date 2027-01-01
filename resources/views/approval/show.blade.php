<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Verifikasi realisasi SPT</h2></x-slot>
    <main class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if (session('warning'))<p role="alert">{{ session('warning') }}</p>@endif
        @if ($errors->any())
            <div role="alert" aria-labelledby="approval-errors-heading">
                <h3 id="approval-errors-heading">Periksa kembali data berikut:</h3>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <p><a href="{{ route('approval.index') }}">Kembali ke daftar pending</a> · <a href="{{ route('approval.riwayat') }}">Riwayat approval</a></p>

        <section class="rounded-md bg-white p-4 shadow-sm" aria-labelledby="approval-detail-heading">
            <h3 id="approval-detail-heading">{{ $realisasi->sptPegawai->spt->no_spt }} — {{ $realisasi->sptPegawai->pegawai?->nama }}</h3>
            <p>Kegiatan: {{ $realisasi->sptPegawai->spt->kegiatan?->nama ?? '—' }}</p>
            <p>Tujuan: {{ $realisasi->sptPegawai->spt->tujuan_1 }}{{ $realisasi->sptPegawai->spt->tujuan_2 ? ' / '.$realisasi->sptPegawai->spt->tujuan_2 : '' }}</p>
            <p>Status verifikasi: {{ ucfirst($realisasi->status_verifikasi) }}</p>
            <p>Total acuan: {{ $realisasi->sptPegawai->acuan_total }} · Total realisasi: {{ $realisasi->real_total }} · Selisih: {{ $realisasi->selisih_total }}</p>
            @if ($realisasi->alasan_melebihi_standar)
                <p>Alasan melebihi standar: {{ $realisasi->alasan_melebihi_standar }}</p>
            @endif
            @if ($realisasi->catatan_verifikasi)
                <p>Catatan verifikasi: {{ $realisasi->catatan_verifikasi }}</p>
            @endif
        </section>

        <section class="overflow-x-auto rounded-md bg-white p-4 shadow-sm" aria-labelledby="comparison-heading">
            <h3 id="comparison-heading">Perbandingan komponen</h3>
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Perbandingan acuan dan realisasi biaya per komponen</caption>
                <thead><tr><th scope="col" class="px-3 py-2">Komponen</th><th scope="col" class="px-3 py-2">Acuan</th><th scope="col" class="px-3 py-2">Realisasi</th><th scope="col" class="px-3 py-2">Selisih</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($components as $component)
                        <tr>
                            <th scope="row" class="px-3 py-2">{{ $component['label'] }}</th>
                            <td class="px-3 py-2">{{ $component['acuan'] }}</td>
                            <td class="px-3 py-2">{{ $component['realisasi'] }}</td>
                            <td class="px-3 py-2">{{ $component['selisih'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-md bg-white p-4 shadow-sm" aria-labelledby="evidence-heading">
            <h3 id="evidence-heading">Bukti terunggah</h3>
            <ul>
                @forelse ($attachments as $attachment)
                    <li>
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($attachment->file_path) }}" target="_blank" rel="noopener">
                            {{ $attachment->file_name }}
                        </a>
                        — {{ $attachment->file_type }} ({{ $attachment->mime_type }}, {{ $attachment->size }} byte)
                    </li>
                @empty
                    <li>Belum ada bukti yang diunggah.</li>
                @endforelse
            </ul>
        </section>

        @if ($realisasi->status_verifikasi === 'pending')
            <section class="space-y-6 rounded-md bg-white p-4 shadow-sm" aria-labelledby="decision-heading">
                <h3 id="decision-heading">Keputusan verifikasi</h3>
                @if ($pendingCount > 1)
                    <p>Anda dapat memutuskan realisasi ini saja atau seluruh {{ $pendingCount }} realisasi pending pada SPT yang sama.</p>
                @endif
                <form action="{{ route('approval.approve', $realisasi) }}" method="POST" aria-labelledby="approve-heading">
                    @csrf
                    <h4 id="approve-heading">Setujui realisasi</h4>
                    <fieldset>
                        <legend>Lingkup persetujuan</legend>
                        <label><input type="radio" name="scope" value="pegawai" @checked(old('scope', 'pegawai') === 'pegawai') required> Pegawai ini saja</label>
                        @if ($pendingCount > 1)
                            <label><input type="radio" name="scope" value="spt" @checked(old('scope') === 'spt')> Semua realisasi pending pada SPT ini</label>
                        @endif
                    </fieldset>
                    <div>
                        <label for="anggaran_id">Baris anggaran kegiatan dan tahun terkait <span aria-hidden="true">*</span></label>
                        <select id="anggaran_id" name="anggaran_id" required>
                            <option value="">Pilih baris anggaran</option>
                            @foreach ($anggarans as $anggaran)
                                <option value="{{ $anggaran->id }}" @selected((string) old('anggaran_id') === (string) $anggaran->id)>
                                    {{ $anggaran->version_type }} — POK {{ $anggaran->kode_pok }} — sisa pagu {{ $anggaran->sisa_pagu }}
                                </option>
                            @endforeach
                        </select>
                        @error('anggaran_id')<p role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="approve-note">Catatan verifikasi (opsional)</label>
                        <textarea id="approve-note" name="catatan">{{ old('catatan') }}</textarea>
                    </div>
                    <button type="submit">Setujui dan perbarui anggaran</button>
                </form>

                <form action="{{ route('approval.reject', $realisasi) }}" method="POST" aria-labelledby="reject-heading">
                    @csrf
                    <h4 id="reject-heading">Tolak realisasi</h4>
                    <fieldset>
                        <legend>Lingkup penolakan</legend>
                        <label><input type="radio" name="scope" value="pegawai" @checked(old('scope', 'pegawai') === 'pegawai') required> Pegawai ini saja</label>
                        @if ($pendingCount > 1)
                            <label><input type="radio" name="scope" value="spt" @checked(old('scope') === 'spt')> Semua realisasi pending pada SPT ini</label>
                        @endif
                    </fieldset>
                    <div>
                        <label for="reject-note">Catatan verifikasi (minimal 10 karakter) <span aria-hidden="true">*</span></label>
                        <textarea id="reject-note" name="catatan" minlength="10" required>{{ old('catatan') }}</textarea>
                        @error('catatan')<p role="alert">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit">Tolak realisasi</button>
                </form>
            </section>
        @endif
    </main>
</x-app-layout>
