<x-layout title="Lupa password">
    <section class="panel mx-auto max-w-lg space-y-4" aria-labelledby="lupa-heading">
        <h1 id="lupa-heading" class="text-2xl font-extrabold text-[#0F172A]">Lupa password?</h1>
        <p class="text-sm text-slate-700">Akun Aksesibel dikelola oleh Pengelola Fasilitas. Untuk mengatur ulang password:</p>
        <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-700">
            <li>Hubungi Pengelola Fasilitas dan sebutkan email akun Anda.</li>
            <li>Pengelola Fasilitas membuat password sementara melalui menu <strong>Pengguna dan Hak Akses</strong>.</li>
            <li>Masuk dengan password sementara, lalu ganti password Anda di halaman <strong>Akun saya</strong>.</li>
        </ol>
        <p class="text-sm text-slate-600">Demi keamanan, jangan bagikan password Anda kepada siapa pun, termasuk Pengelola Fasilitas.</p>
        <a class="button" href="{{ route('login') }}">Kembali ke halaman masuk</a>
    </section>
</x-layout>
