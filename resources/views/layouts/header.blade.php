<!DOCTYPE html>
<html lang="tr">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="description" content="@yield('meta_description', 'Not Defteri: notlar, fikirler ve deneyimler.')" />
        <meta name="robots" content="@yield('meta_robots', 'index,follow,max-image-preview:large')" />
        <meta name="color-scheme" content="light dark" />
        <link rel="canonical" href="@yield('canonical_url', url()->current())" />
        <meta property="og:locale" content="tr_TR" />
        <meta property="og:site_name" content="Not Defteri" />
        <meta property="og:type" content="@yield('og_type', 'website')" />
        <meta property="og:title" content="@yield('meta_title', trim($__env->yieldContent('title', 'Not Defteri')) . ' · Not Defteri')" />
        <meta property="og:description" content="@yield('meta_description', 'Not Defteri: notlar, fikirler ve deneyimler.')" />
        <meta property="og:url" content="@yield('canonical_url', url()->current())" />
        @hasSection('og_image')<meta property="og:image" content="@yield('og_image')" />@endif
        <meta name="twitter:card" content="@hasSection('og_image')summary_large_image @else summary @endif" />
        <meta name="twitter:title" content="@yield('meta_title', trim($__env->yieldContent('title', 'Not Defteri')) . ' · Not Defteri')" />
        <meta name="twitter:description" content="@yield('meta_description', 'Not Defteri: notlar, fikirler ve deneyimler.')" />
        @hasSection('og_image')<meta name="twitter:image" content="@yield('og_image')" />@endif
        @hasSection('article_published')<meta property="article:published_time" content="@yield('article_published')" /><meta property="article:modified_time" content="@yield('article_modified')" />@endif
        <title>@yield('meta_title', trim($__env->yieldContent('title', 'Not Defteri')) . ' · Not Defteri')</title>
        @stack('structured_data')
        <link rel="icon" type="image/x-icon" href="{{ asset('tema/assets/favicon.ico') }}" />
        <script src="{{ asset('js/theme.js') }}"></script>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
        <link href="{{ asset('tema/css/styles.css') }}" rel="stylesheet" />
        <link href="{{ asset('css/site.css') }}" rel="stylesheet" />
    </head>
    <body>
        <a class="skip-link" href="#main-content">İçeriğe geç</a>
        <nav class="site-nav" aria-label="Ana menü">
            <div class="nav-inner">
                <a class="brand" href="{{ url('/') }}"><span class="brand-mark">N</span><span>Not Defteri<span class="brand-dot">.</span></span></a>
                <div class="nav-links">
                    <a class="{{ request()->is('/') ? 'is-active' : '' }}" href="{{ url('/') }}">Anasayfa</a>
                    <a class="{{ request()->is('hakkimda') ? 'is-active' : '' }}" href="{{ url('hakkimda') }}">Hakkımda</a>
                    <a class="{{ request()->is('blog-yazilarim') ? 'is-active' : '' }}" href="{{ url('blog-yazilarim') }}">Yazılar</a>
                    <a class="{{ request()->is('iletisim') ? 'is-active' : '' }}" href="{{ url('iletisim') }}">İletişim</a>
                </div>
                <button class="theme-toggle" type="button" aria-label="Koyu temaya geç" title="Koyu temaya geç" aria-pressed="false"><span class="theme-toggle-icon" aria-hidden="true">☾</span><span class="theme-toggle-text">Koyu tema</span></button>
                @auth
                    <details class="site-user-menu">
                        <summary class="theme-toggle" aria-label="Kullanıcı menüsü">{{ auth()->user()->name }} <span class="theme-toggle-icon" aria-hidden="true">⌄</span></summary>
                        <div class="site-user-dropdown">
                            <a href="#">Profil sayfam</a>
                            <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Oturumu kapat</button></form>
                        </div>
                    </details>
                @else
                    <a class="theme-toggle login-button" href="{{ route('login') }}" aria-label="Giriş yap" title="Giriş yap"><span class="theme-toggle-icon" aria-hidden="true">↪</span><span class="theme-toggle-text">Giriş yap</span></a>
                @endauth
            </div>
        </nav>
