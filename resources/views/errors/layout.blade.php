{{-- Halaman error mandiri: tidak memakai Vite/Livewire agar tetap tampil walau aset atau database bermasalah. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') · @yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;
             font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#0f172a;
             background:linear-gradient(135deg,#eef0fb,#f1f5f9)}
        .box{width:100%;max-width:440px;text-align:center}
        .logo{width:56px;height:56px;margin:0 auto 20px}
        .code{font-size:14px;font-weight:600;letter-spacing:.12em;color:#3730a3}
        h1{margin:6px 0 10px;font-size:24px;line-height:1.3}
        p{margin:0 0 24px;color:#475569;font-size:15px;line-height:1.6}
        .actions{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}
        a.btn{display:inline-block;padding:10px 16px;border-radius:8px;font-size:14px;font-weight:500;text-decoration:none}
        .primary{background:#3730a3;color:#fff}.primary:hover{background:#312e81}
        .secondary{border:1px solid #cbd5e1;color:#334155;background:#fff}.secondary:hover{background:#f8fafc}
        footer{margin-top:40px;font-size:12px;color:#64748b}
        footer a{color:#3730a3}
    </style>
</head>
<body>
<main class="box">
    <svg class="logo" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect width="64" height="64" rx="16" fill="#3730a3"/><path d="M32 18l20 9-20 9-20-9z" fill="#fff"/><path d="M21 32v9c0 3.5 5 7 11 7s11-3.5 11-7v-9l-11 5z" fill="#fff" fill-opacity="0.85"/><path d="M50 28v11" stroke="#f2b63d" stroke-width="2.6" stroke-linecap="round"/><circle cx="50" cy="41" r="2.6" fill="#f2b63d"/></svg>
    <div class="code">GALAT @yield('code')</div>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <div class="actions">
        @section('actions')
            <a class="btn primary" href="{{ url('/dashboard') }}">Ke Dashboard</a>
            <a class="btn secondary" href="javascript:history.back()">Kembali</a>
        @show
    </div>
    <footer>{{ config('app.name') }} · Dikembangkan oleh <a href="{{ config('kampus.developer.url') }}" rel="noopener">{{ config('kampus.developer.name') }}</a></footer>
</main>
</body>
</html>
