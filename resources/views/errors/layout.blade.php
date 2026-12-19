<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · TugasHub</title>
    {{-- Tanpa Vite/jaringan agar halaman error tetap tampil walau aset belum dibangun. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1rem; box-sizing: border-box;
               background: #F5F6FA; color: #1F2937; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .card { width: 100%; max-width: 28rem; box-sizing: border-box; background: #fff; border: 1px solid #E5E7EB;
                border-radius: .75rem; padding: 2rem 1.5rem; text-align: center; }
        .brand { margin: 0 0 1rem; font-weight: 700; color: #3346A8; }
        .code { margin: 0; font-size: 3rem; font-weight: 700; line-height: 1; color: #3346A8; }
        h1 { margin: .75rem 0 .5rem; font-size: 1.25rem; }
        p.msg { margin: 0; color: #4B5563; line-height: 1.6; }
        a.btn { display: inline-block; margin-top: 1.25rem; padding: .625rem 1rem; border-radius: .5rem; background: #3346A8;
                color: #fff; font-weight: 600; text-decoration: none; }
        a.btn:hover { background: #293987; }
        a.btn:focus-visible { outline: 3px solid #3346A8; outline-offset: 2px; }
    </style>
</head>
<body>
    <main class="card">
        <p class="brand">TugasHub</p>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p class="msg">@yield('message')</p>
        <a class="btn" href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
