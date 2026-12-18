<!DOCTYPE html>
<html lang="tr">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="description" content="@yield('meta_description', $siteSettings->meta_description ?: $siteSettings->site_description ?: 'Not Defteri: notlar, fikirler ve deneyimler.')" />
        <meta name="robots" content="@yield('meta_robots', 'index,follow,max-image-preview:large')" />
        <meta name="color-scheme" content="light dark" />
        <link rel="canonical" href="@yield('canonical_url', url()->current())" />
        <meta property="og:locale" content="tr_TR" />
        <meta name="keywords" content="{{ $siteSettings->meta_keywords }}" />
        @if($siteSettings->geo_locality)<meta name="geo.placename" content="{{ $siteSettings->geo_locality }}" />@endif
        @if($siteSettings->geo_region)<meta name="geo.region" content="{{ $siteSettings->geo_country }}-{{ $siteSettings->geo_region }}" />@endif
        @if($siteSettings->geo_latitude && $siteSettings->geo_longitude)<meta name="geo.position" content="{{ $siteSettings->geo_latitude }};{{ $siteSettings->geo_longitude }}" /><meta name="ICBM" content="{{ $siteSettings->geo_latitude }}, {{ $siteSettings->geo_longitude }}" />@endif
        <meta property="og:site_name" content="{{ $siteSettings->site_name }}" />
        <meta property="og:type" content="@yield('og_type', 'website')" />
        <meta property="og:title" content="@yield('meta_title', trim($__env->yieldContent('title', 'Not Defteri')) . ' · Not Defteri')" />
        <meta property="og:description" content="@yield('meta_description', $siteSettings->meta_description ?: $siteSettings->site_description ?: 'Not Defteri: notlar, fikirler ve deneyimler.')" />
        <meta property="og:url" content="@yield('canonical_url', url()->current())" />
        @if($siteSettings->og_image_path)<meta property="og:image" content="{{ Storage::disk('public')->url($siteSettings->og_image_path) }}" />@elseif($siteSettings->logo_path)<meta property="og:image" content="{{ Storage::disk('public')->url($siteSettings->logo_path) }}" />@elseif($__env->hasSection('og_image'))<meta property="og:image" content="@yield('og_image')" />@endif
        <meta name="twitter:card" content="@hasSection('og_image')summary_large_image @else summary @endif" />
        <meta name="twitter:title" content="@yield('meta_title', trim($__env->yieldContent('title', 'Not Defteri')) . ' · Not Defteri')" />
        <meta name="twitter:description" content="@yield('meta_description', 'Not Defteri: notlar, fikirler ve deneyimler.')" />
        @hasSection('og_image')<meta name="twitter:image" content="@yield('og_image')" />@endif
        @hasSection('article_published')<meta property="article:published_time" content="@yield('article_published')" /><meta property="article:modified_time" content="@yield('article_modified')" />@endif
        <title>@yield('meta_title', $siteSettings->meta_title ?: trim($__env->yieldContent('title', $siteSettings->site_name)) . ' · ' . $siteSettings->site_name)</title>
        @stack('structured_data')
        <link rel="icon" type="image/x-icon" href="{{ asset('tema/assets/favicon.ico') }}" />
        <script src="{{ asset('js/theme.js') }}"></script>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
        <link href="{{ asset('tema/css/styles.css') }}" rel="stylesheet" />
        <link href="{{ asset('css/site.css') }}" rel="stylesheet" />
    </head>
    <body>
        <a class="skip-link" href="#main-content">İçeriğe geç</a>
        @if(auth()->check() && session()->has('impersonator_id'))
            <div class="impersonation-banner" role="status">
                <span>Şu anda <strong>{{ auth()->user()->name }}</strong> hesabını yönetici olarak görüntülüyorsunuz.</span>
                <form method="post" action="{{ route('impersonation.stop') }}">@csrf<button type="submit">Yönetici hesabına dön</button></form>
            </div>
        @endif
        @if($webBanner && request()->cookie('web_banner_dismissed') !== (string) $webBanner->id)
            <div class="web-notice-banner" data-banner-id="{{ $webBanner->id }}" role="status">
                <i class="bi {{ $webBanner->icon }}" aria-hidden="true"></i>
                <strong>{{ $webBanner->title }}</strong>
                <span>{{ $webBanner->message }}</span>
                @if($webBanner->url)<a href="{{ $webBanner->url }}" data-dismiss-web-banner>{{ $webBanner->url === '/' ? 'Aç' : 'Daha fazla bilgi' }}</a>@endif
                <button type="button" class="web-notice-dismiss" aria-label="Bildirimi kapat" data-dismiss-web-banner>×</button>
            </div>
            <script>
                document.querySelectorAll('[data-dismiss-web-banner]').forEach(function (element) {
                    element.addEventListener('click', function () {
                        document.cookie = 'web_banner_dismissed={{ $webBanner->id }}; max-age=31536000; path=/; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
                    });
                });
                document.querySelector('.web-notice-dismiss')?.addEventListener('click', function () {
                    document.cookie = 'web_banner_dismissed={{ $webBanner->id }}; max-age=31536000; path=/; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
                    document.querySelector('.web-notice-banner')?.remove();
                });
            </script>
        @endif
        <nav class="site-nav" aria-label="Ana menü">
            <div class="nav-inner">
                <a class="brand" href="{{ url('/') }}">@if($siteSettings->logo_path)<img src="{{ Storage::disk('public')->url($siteSettings->logo_path) }}" alt="{{ $siteSettings->site_name }}" style="max-height:42px;max-width:160px">@else<span class="brand-mark">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>@endif<span>{{ $siteSettings->site_name }}<span class="brand-dot">.</span></span></a>
                <div class="nav-links">
                    <a class="{{ request()->is('/') ? 'is-active' : '' }}" href="{{ url('/') }}">Anasayfa</a>
                    <a class="{{ request()->is('hakkimda') ? 'is-active' : '' }}" href="{{ url('hakkimda') }}">Hakkımda</a>
                    <a class="{{ request()->is('blog-yazilarim') ? 'is-active' : '' }}" href="{{ url('blog-yazilarim') }}">Yazılar</a>
                    <a class="{{ request()->is('iletisim') ? 'is-active' : '' }}" href="{{ url('iletisim') }}">İletişim</a>
                </div>
                <button class="theme-toggle" type="button" aria-label="Koyu temaya geç" title="Koyu temaya geç" aria-pressed="false"><span class="theme-toggle-icon" aria-hidden="true">☾</span><span class="theme-toggle-text">Koyu tema</span></button>
                @auth
                    @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                    <details class="site-user-menu">
                        <summary class="theme-toggle" aria-label="Kullanıcı menüsü, {{ $unreadNotificationCount }} okunmamış bildirim">
                            {{ auth()->user()->name }}
                            @if($unreadNotificationCount > 0)<span class="user-notification-badge" aria-label="{{ $unreadNotificationCount }} okunmamış bildirim">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif
                            <span class="theme-toggle-icon" aria-hidden="true">⌄</span>
                        </summary>
                        <div class="site-user-dropdown">
                            <a href="{{ route('profile.mine') }}">Profil sayfam</a>
                            <a href="{{ route('notifications.index') }}">Bildirimler @if($unreadNotificationCount > 0)<span class="notification-count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif</a>
                            <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Oturumu kapat</button></form>
                        </div>
                    </details>
                @else
                    <a class="theme-toggle login-button" href="{{ route('login') }}" aria-label="Giriş yap" title="Giriş yap"><span class="theme-toggle-icon" aria-hidden="true">↪</span><span class="theme-toggle-text">Giriş yap</span></a>
                @endauth
            </div>
        </nav>
