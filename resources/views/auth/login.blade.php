<x-layout title="Masuk">
    <form class="panel mx-auto max-w-lg space-y-5" method="POST" action="{{ route('login.store') }}">
        @csrf
        <h1 class="text-2xl font-extrabold text-[#0F172A]">Masuk ke Aksesibel</h1>
        <div><label for="email">Email</label><input class="field" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
        <div><label for="password">Password</label><input class="field" id="password" name="password" type="password" autocomplete="current-password" required></div>
        <p class="text-sm"><a class="text-teal-800 underline" href="{{ route('password.help') }}">Lupa password?</a></p>
        <button class="button" type="submit">Masuk</button>
        <p class="text-sm">Belum punya akun? <a class="text-teal-800 underline" href="{{ route('register') }}">Daftar sebagai masyarakat</a></p>
    </form>
</x-layout>
