<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Tambah Bagian</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm" aria-labelledby="bagian-form-title">
                <h3 id="bagian-form-title" class="mb-6 text-lg font-medium text-gray-900">Data Bagian</h3>
                @include('master.bagian._form')
            </section>
        </div>
    </div>
</x-app-layout>
