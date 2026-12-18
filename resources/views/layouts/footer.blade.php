        <footer class="site-footer">
            <div class="footer-inner">
                <a class="brand footer-brand" href="{{ url('/') }}">@if($siteSettings->logo_path)<img src="{{ Storage::disk('public')->url($siteSettings->logo_path) }}" alt="{{ $siteSettings->site_name }}" style="max-height:42px;max-width:160px">@else<span class="brand-mark">{{ mb_substr($siteSettings->site_name, 0, 1) }}</span>@endif<span>{{ $siteSettings->site_name }}<span class="brand-dot">.</span></span></a>
                <p>{{ $siteSettings->tagline ?: $siteSettings->site_description ?: 'Fikirler, notlar ve keşifler.' }}</p>
                <span class="footer-copy">© {{ date('Y') }} {{ $siteSettings->site_name }} · Tüm hakları saklıdır.</span>
            </div>
        </footer>
        @stack('scripts')
    </body>
</html>
