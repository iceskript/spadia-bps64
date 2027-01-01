<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Ubah SPT {{ $spt->no_spt }}</h2></x-slot>
    <main class="mx-auto max-w-3xl space-y-4 px-4 py-8 sm:px-6 lg:px-8">
        <p><a href="{{ route('spt.show', $spt) }}">Kembali ke detail SPT</a></p>
        @if ($errors->any())
            <div role="alert" aria-labelledby="spt-errors-heading">
                <h3 id="spt-errors-heading">Periksa kembali data berikut:</h3>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @include('spt._form')
    </main>
</x-app-layout>
