@extends('layouts.master')
@section('title', $blog->title)
@section('meta_title', $seo['title'])
@section('meta_description', $seo['description'])
@section('canonical_url', $seo['canonical'])
@section('og_type', 'article')
@section('article_published', $seo['published_at'])
@section('article_modified', $seo['modified_at'])
@if ($seo['image'])
    @section('og_image', $seo['image'])
@endif
@push('structured_data')
<script type="application/ld+json">@json($seo['schema'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
@endpush
@section('content')
<main id="main-content" class="wrap interior-page blog-detail-page">
    <div class="blog-layout">
        @include('blogs._filters-sidebar')
        <div class="blog-main-column">
    <article>
        <header class="page-intro">
            <span class="post-category">
                @forelse ($blog->categories as $category)
                    <a href="{{ route('blogs.index', ['kategori' => $category->slug]) }}">{{ $category->name }}</a>@if (! $loop->last), @endif
                @empty
                    <span>Kategorisiz</span>
                @endforelse
            </span>
            <h1>{{ $blog->title }}</h1>
            <p>{{ $blog->excerpt }}</p>
            <p class="blog-detail-meta">
                <time datetime="{{ $seo['published_at'] }}">{{ optional($blog->published_at)->format('d.m.Y') ?? $blog->created_at->format('d.m.Y') }}</time>
                · {{ $blog->user?->name ?? 'Not Defteri' }}
                · {{ number_format($blog->views_count) }} okunma
            </p>
            @if ($blog->cover_image)
                <img class="blog-cover" src="{{ $blog->cover_image }}" alt="{{ $blog->title }}" loading="eager" fetchpriority="high" decoding="async">
            @endif
        </header>

        <div class="blog-article-content blog-detail-content">
            {!! $blog->content !!}
        </div>

        @if (is_array($blog->tags) && count($blog->tags))
            <div class="post-tags blog-detail-tags" aria-label="Etiketler">
                @foreach ($blog->tags as $tag)
                    <a href="{{ route('blogs.index', ['etiket' => $tag]) }}">{{ $tag }}</a>
                @endforeach
            </div>
        @endif

        <div class="blog-reactions d-flex flex-wrap align-items-center gap-2 my-4">
            <form method="POST" action="{{ route('blogs.reaction', $blog->slug) }}">@csrf
                <input type="hidden" name="reaction" value="like">
                <button class="button {{ $currentReaction === 'like' ? 'button-primary' : 'button-light' }}" type="submit" aria-pressed="{{ $currentReaction === 'like' ? 'true' : 'false' }}">👍 Beğen ({{ number_format($blog->likes_count) }})</button>
            </form>
            <form method="POST" action="{{ route('blogs.reaction', $blog->slug) }}">@csrf
                <input type="hidden" name="reaction" value="dislike">
                <button class="button {{ $currentReaction === 'dislike' ? 'button-primary' : 'button-light' }}" type="submit" aria-pressed="{{ $currentReaction === 'dislike' ? 'true' : 'false' }}">👎 Beğenme ({{ number_format($blog->dislikes_count) }})</button>
            </form>
        </div>
    </article>

    @include('blogs._comments')

    <a class="text-link" href="{{ route('blogs.index') }}">← Tüm yazılara dön</a>
        </div>
        @include('blogs._highlights-sidebar')
    </div>
</main>
@endsection
