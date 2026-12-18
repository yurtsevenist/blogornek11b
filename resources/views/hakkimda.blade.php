@extends('layouts.master')
@section('title', 'Hakkımda')
@section('content')
<main id="main-content" class="wrap interior-page">
    <header class="page-intro"><span class="eyebrow">{{ $settings->about_eyebrow ?: 'KISACA BEN' }}</span><h1>{{ $settings->about_title ?: 'Merakla başlayan bir yolculuk.' }}</h1><p>{{ $settings->about_intro ?: 'Bu alan, nelerden ilham aldığımı ve burada neyi paylaşmak istediğimi anlattığım küçük bir köşe.' }}</p></header>
    <section class="about-layout">
        <div class="about-visual" aria-hidden="true"><div class="about-initial">N<span>.</span></div><div class="about-caption">Düşünmek · Öğrenmek · Paylaşmak</div></div>
        <div class="about-copy"><span class="eyebrow">HİKÂYEM</span><h2>{{ $settings->about_story_title ?: 'Selam, ben bu sayfanın yazarıyım.' }}</h2>@if($settings->about_content)<div>{!! $settings->about_content !!}</div>@else<p>Yeni fikirlerin peşinden gitmeyi, öğrendiklerimi not etmeyi ve farklı bakış açılarını keşfetmeyi seviyorum. Bu blog, tüm bu notları bir araya getirmek için açtığım kişisel bir alan.</p><p>Burada düşünceler, üretkenlik, öğrenme ve gündelik hayatta karşıma çıkan küçük keşifler üzerine yazıyorum. Her yazı, biraz daha dikkatli bakma ve öğrendiklerimi paylaşma fırsatı.</p>@endif<div class="about-tags"><span>Merak</span><span>Notlar</span><span>Yeni fikirler</span></div><a class="text-link" href="{{ url('blog-yazilarim') }}">Yazılarıma göz at <span aria-hidden="true">→</span></a></div>
    </section>
    <section class="values-row"><div><span class="value-index">01</span><h3>Sürekli öğren</h3><p>Her gün yeni bir şey keşfetmeye açık kal.</p></div><div><span class="value-index">02</span><h3>Sade anlat</h3><p>Karmaşık fikirleri anlaşılır kılmaya çalış.</p></div><div><span class="value-index">03</span><h3>Paylaş</h3><p>Bir not, başka bir fikrin başlangıcı olabilir.</p></div></section>
</main>
@endsection
