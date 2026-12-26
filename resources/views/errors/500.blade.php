{{-- Sengaja tanpa layout aplikasi agar tetap tampil walau database atau sesi bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terjadi kesalahan · Aksesibel</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; background: #f8fafc; color: #0f172a; }
        main { max-width: 32rem; padding: 2rem; text-align: center; }
        a { display: inline-block; margin-top: 1rem; padding: .7rem 1.2rem; border-radius: .5rem; background: #1d4ed8; color: #fff; text-decoration: none; font-weight: 600; }
        p { color: #475569; }
    </style>
</head>
<body>
    <main>
        <p>Kode 500</p>
        <h1>Terjadi kesalahan pada server</h1>
        <p>Maaf, permintaan Anda belum bisa diproses. Coba lagi beberapa saat lagi.</p>
        <a href="/">Ke beranda</a>
    </main>
</body>
</html>
