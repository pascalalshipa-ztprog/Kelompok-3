<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7f2">
    <title>@yield('title') | SuaraKampus</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
</head>
<body class="auth-page">
    <main class="auth-stage">
        <section class="auth-showcase" aria-label="Tentang portal pengaduan mahasiswa">
            <div class="auth-showcase-grid" aria-hidden="true"></div>
            <a class="auth-brand auth-brand--showcase" href="{{ route('login') }}" aria-label="SuaraKampus, halaman masuk">
                <span class="auth-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 19V8.5L12 4l8 4.5V19M8 19v-6h8v6M3 19h18M9 9h.01M15 9h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <span>
                    <span class="auth-brand-name">SuaraKampus</span>
                    <span class="auth-brand-caption">Portal Pengaduan</span>
                </span>
            </a>

            <div class="auth-showcase-copy">
                <p class="auth-showcase-eyebrow"><span></span> Sistem Pengaduan Mahasiswa</p>
                <h2>Setiap suara<br><em>menjadi perubahan.</em></h2>
                <p>Sampaikan aspirasi kampus dengan aman, terpantau, dan mudah ditindaklanjuti.</p>
            </div>

            <div class="complaint-flow" aria-label="Alur pengaduan mahasiswa" role="img">
                <div class="complaint-flow-line" aria-hidden="true"><span></span></div>
                <article class="flow-card flow-card--report">
                    <span class="flow-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M7 3h7l3 3v15H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 3v4h4M9 11h6M9 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    </span>
                    <span><small>LAPORAN</small><strong>Pengaduan masuk</strong></span>
                </article>
                <article class="flow-card flow-card--process">
                    <span class="flow-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M20 12a8 8 0 1 1-2.34-5.66M20 4v6h-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span><small>STATUS</small><strong>Diproses admin</strong></span>
                </article>
                <article class="flow-card flow-card--done">
                    <span class="flow-card-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="m5 12 4 4L19 6" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span><small>HASIL</small><strong>Tindak lanjut selesai</strong></span>
                </article>
            </div>
        </section>

        <section class="auth-shell" aria-label="Form autentikasi">
            <div class="auth-card">
                @unless (request()->routeIs('password.*'))
                    <nav class="auth-mode-switch" aria-label="Pilih formulir autentikasi">
                        <a class="{{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Masuk</a>
                        <a class="{{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Daftar</a>
                    </nav>
                @endunless

                <a class="auth-brand auth-brand--mobile" href="{{ route('login') }}" aria-label="SuaraKampus, halaman masuk">
                    <span class="auth-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 19V8.5L12 4l8 4.5V19M8 19v-6h8v6M3 19h18M9 9h.01M15 9h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <span>
                        <span class="auth-brand-name">SuaraKampus</span>
                        <span class="auth-brand-caption">Portal Pengaduan</span>
                    </span>
                </a>

                @yield('content')

                <p class="auth-footnote">Ruang aman untuk menyampaikan aspirasi dan membangun kampus bersama.<br>Copyright © 2026 Ztecno</p>
            </div>
        </section>
    </main>
</body>
</html>