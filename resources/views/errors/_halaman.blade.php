{{-- Tampilan galat bersama: $kode, $judul, $pesan --}}
<x-layout :title="$judul">
    <section class="public-container grid justify-items-center gap-4 py-16 text-center" aria-labelledby="error-heading">
        <p class="text-sm font-semibold text-primary">Kode {{ $kode }}</p>
        <h1 id="error-heading" class="text-2xl font-bold">{{ $judul }}</h1>
        <p class="max-w-xl text-slate-600">{{ $pesan }}</p>
        <div class="mt-2 flex flex-wrap justify-center gap-3">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="button-secondary">Kembali ke halaman sebelumnya</a>
            <a href="{{ route('home') }}" class="button"><x-icon name="arrow" :size="16" /> Ke beranda</a>
        </div>
    </section>
</x-layout>
