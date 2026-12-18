@extends('layouts.master')
@section('title', 'Anasayfa')
@section('canonical_url', url('/'))
@push('structured_data')
<script type="application/ld+json">@php echo json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $siteSettings->site_name, 'description' => $siteSettings->site_description, 'url' => url('/'), 'inLanguage' => 'tr-TR'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); @endphp</script>
@endpush
@section('content')
<main id="main-content">
    <section class="hero wrap">
        <div class="hero-copy">
            <span class="eyebrow"><span class="status-dot"></span> {{ $siteSettings->site_name }}
                @if ($siteSettings->tagline)
                    · {{ $siteSettings->tagline }}
                @else
                    · Kişisel bloguma hoş geldin
                @endif
            </span>
            <h1>Merak ettiklerim,<br><span>öğrendiklerim.</span></h1>
            <p class="hero-lead">{{ $siteSettings->site_description ?: 'Burada fikirlerimi, deneyimlerimi ve yeni keşiflerimi sade notlara dönüştürüyorum. Umarım sana da ilham verir.' }}</p>
            <div class="hero-actions"><a class="button button-primary" href="{{ url('blog-yazilarim') }}">Yazıları keşfet <span aria-hidden="true">↗</span></a><a class="text-link" href="{{ url('hakkimda') }}">Beni tanı <span aria-hidden="true">→</span></a></div>
            <div class="hero-note"><span class="note-line"></span><span>Yavaşla, düşün, paylaş.</span></div>
        </div>
        <div class="hero-art" aria-hidden="true"><div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div><div class="art-sun"></div><div class="art-card"><span class="art-card-label">BUGÜNÜN NOTU</span><span class="art-card-title">Her şey<br>bir soruyla<br>başlar.</span><span class="art-card-foot">Düşünceler üzerine · 04 dk</span></div><span class="art-spark spark-one">✳</span><span class="art-spark spark-two">✳</span></div>
    </section>
    <section class="section-block wrap">
        <div class="section-heading"><div><span class="eyebrow">GÜNCELDEN</span><h2>Son yazılar</h2></div><a class="text-link" href="{{ url('blog-yazilarim') }}">Tüm yazılar <span aria-hidden="true">→</span></a></div>
        <div class="post-grid">
            @forelse ($blogs as $blog)
                <article class="post-card">
                    <span class="post-category">
                        @forelse ($blog->categories as $category)
                            <a href="{{ route('blogs.index', ['kategori' => $category->slug]) }}">{{ $category->name }}</a>@if (! $loop->last), @endif
                        @empty
                            <span>KATEGORİSİZ</span>
                        @endforelse
                    </span>
                    <span class="post-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <h3><a href="{{ route('blogs.show', $blog->slug) }}">{{ $blog->title }}</a></h3>
                    <p>{{ $blog->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($blog->content), 120) }}</p>
                    @if (!empty($blog->tags))
                        <div class="post-tags" aria-label="Etiketler">
                            @foreach ($blog->tags as $tag)
                                <a href="{{ route('blogs.index', ['etiket' => $tag]) }}">{{ $tag }}</a>
                            @endforeach
                        </div>
                    @endif
                    <span class="post-meta">{{ $blog->created_at->format('d.m.Y') }} <span aria-hidden="true">↗</span></span>
                </article>
            @empty
                <p>Henüz blog yazısı eklenmemiş.</p>
            @endforelse
        </div>
    </section>
    <section class="closing-banner wrap"><div><span class="eyebrow">BİRLİKTE KONUŞALIM</span><h2>Aklında bir şey mi var?</h2><p>Bir merhaba, bir fikir ya da sadece kısa bir not bırakabilirsin.</p></div><a class="button button-light" href="{{ url('iletisim') }}">İletişime geç <span aria-hidden="true">↗</span></a></section>
</main>
@endsection
