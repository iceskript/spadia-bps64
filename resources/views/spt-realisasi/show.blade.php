<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Detail realisasi SPT</h2></x-slot>
    <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <div role="alert" aria-labelledby="approval-errors-heading">
                <h3 id="approval-errors-heading">Periksa kembali data berikut:</h3>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <p><a href="{{ route('spt-realisasi.index') }}">Kembali ke daftar realisasi</a></p>
        <section class="rounded-md bg-white p-4 shadow-sm">
            <h3>{{ $realisasi->sptPegawai->spt->no_spt }} — {{ $realisasi->sptPegawai->pegawai?->nama }}</h3>
            <p>Tujuan: {{ $realisasi->sptPegawai->spt->tujuan_1 }}{{ $realisasi->sptPegawai->spt->tujuan_2 ? ' / '.$realisasi->sptPegawai->spt->tujuan_2 : '' }}</p>
            <p>Status verifikasi: {{ ucfirst($realisasi->status_verifikasi) }}</p>
            <p>Total acuan: {{ $realisasi->sptPegawai->acuan_total }}</p>
            <p>Total realisasi: {{ $realisasi->real_total }}</p>
            <p>Selisih: {{ $realisasi->selisih_total }}</p>
            <p>Alasan melebihi standar: {{ $realisasi->alasan_melebihi_standar ?: '—' }}</p>
            @if ($realisasi->catatan_verifikasi)
                <p>Catatan verifikasi: {{ $realisasi->catatan_verifikasi }}</p>
            @endif
            <dl>
                @foreach ([
                    'Tiket pesawat' => 'real_tiket_pesawat',
                    'Uang harian' => 'real_uh',
                    'Uang harian tujuan 1' => 'real_uh_tujuan_1',
                    'Uang harian tujuan 2' => 'real_uh_tujuan_2',
                    'Diklat' => 'real_diklat',
                    'Hotel per malam' => 'real_hotel_per_malam',
                    'Transport darat' => 'real_transport_darat',
                    'Transport bandara' => 'real_transport_bandara',
                ] as $label => $field)
                    <dt>{{ $label }}</dt><dd>{{ $realisasi->{$field} }}</dd>
                @endforeach
            </dl>
        </section>

        @if (auth()->user()->hasRole('keuangan') && $realisasi->status_verifikasi === 'pending')
            <p><a href="{{ route('approval.show', $realisasi) }}">Buka verifikasi keuangan</a></p>
        @elseif ($realisasi->status_verifikasi === 'rejected')
            <p><a href="{{ route('spt-realisasi.create', ['spt_pegawai_id' => $realisasi->spt_pegawai_id]) }}">Kirim ulang realisasi</a></p>
        @endif
    </main>
</x-app-layout>
