@php
    $viewerReaction = auth()->check() ? $comment->reactions->firstWhere('user_id', auth()->id()) : null;
    $emojiCounts = $comment->reactions->where('reaction', 'emoji')->groupBy('emoji');
    $editPanelId = 'comment-edit-'.$comment->id;
    $replyPanelId = 'comment-reply-'.$comment->id;
    $repliesPanelId = 'comment-replies-'.$comment->id;
@endphp
<article class="comment-card {{ $depth ? 'comment-reply' : '' }}" id="comment-{{ $comment->id }}" data-comment-id="{{ $comment->id }}">
    <header class="comment-card-header">
        <div class="comment-author"><span class="comment-avatar">{{ mb_substr($comment->user?->name ?? 'Ü', 0, 1) }}</span><div><strong>
            @if($comment->user)
                <a href="{{ route('profiles.show', $comment->user) }}">{{ $comment->user->name }}</a>
            @else
                Silinmiş kullanıcı
            @endif
        </strong><time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->format('d.m.Y H:i') }}</time></div></div>
        @if($comment->updated_at->gt($comment->created_at->addMinute()))<span class="comment-edited">Düzenlendi</span>@endif
    </header>
    @if($comment->replies_count > 0)
        <button type="button" class="comment-body comment-body-expand" data-comment-quote-text data-toggle-replies data-reply-count="{{ $comment->replies_count }}" aria-controls="{{ $repliesPanelId }}" aria-expanded="false" aria-label="Yanıtları gör">{{ $comment->body }}</button>
    @else
        <div class="comment-body" data-comment-quote-text>{{ $comment->body }}</div>
    @endif
    <div class="comment-actions">
        @auth
            @foreach(['like' => '👍', 'dislike' => '👎'] as $reaction => $icon)
                <form method="post" action="{{ route('comments.reaction', $comment) }}">@csrf<input type="hidden" name="reaction" value="{{ $reaction }}"><button class="comment-action {{ $viewerReaction?->reaction === $reaction ? 'is-selected' : '' }}" type="submit" aria-label="{{ $reaction === 'like' ? 'Beğen' : 'Beğenme' }}">{{ $icon }} {{ $reaction === 'like' ? $comment->likes_count : $comment->dislikes_count }}</button></form>
            @endforeach
            <div class="comment-emoji-reactions">@foreach(['❤️','😂','😮','😢','🔥','👏'] as $emoji)<form method="post" action="{{ route('comments.reaction', $comment) }}">@csrf<input type="hidden" name="reaction" value="emoji"><input type="hidden" name="emoji" value="{{ $emoji }}"><button class="comment-action {{ $viewerReaction?->emoji === $emoji ? 'is-selected' : '' }}" type="submit" aria-label="{{ $emoji }} tepkisi">{{ $emoji }} @if($emojiCounts->has($emoji)){{ $emojiCounts[$emoji]->count() }}@endif</button></form>@endforeach</div>
            @if($comment->replies_count > 0)
                <button type="button" class="comment-action comment-replies-toggle" data-toggle-replies data-reply-count="{{ $comment->replies_count }}" aria-controls="{{ $repliesPanelId }}" aria-expanded="false" data-replies-url="{{ route('comments.replies', $comment) }}">Yanıtları gör ({{ $comment->replies_count }})</button>
            @endif
            @if($depth < 2)
                <button type="button" class="comment-action" data-comment-reply-toggle="{{ $replyPanelId }}">Yanıtla</button>
                <button type="button" class="comment-action" data-quote-comment aria-label="Yorumu alıntıla" title="Alıntıla" data-quote-author="{{ $comment->user?->name ?? 'Silinmiş kullanıcı' }}">Alıntıla</button>
            @endif
            @if((int) $comment->user_id === (int) auth()->id())
                <button type="button" class="comment-action" data-comment-edit-toggle="{{ $editPanelId }}">Düzenle</button>
                <form method="post" action="{{ route('comments.destroy', $comment) }}" data-swal-confirm="Bu yorum ve tepkileri silinecek." data-swal-title="Yorum silinsin mi?" data-swal-icon="warning" data-swal-button="Evet, sil">@csrf @method('delete')<button class="comment-action comment-delete" type="submit">Sil</button></form>
            @else
                <form method="post" action="{{ route('comments.report', $comment) }}" class="comment-report-form" data-swal-confirm="Bu yorumu yönetime bildirmek istiyor musunuz?" data-swal-title="Yorumu bildir" data-swal-icon="warning" data-swal-button="Bildir">
                    @csrf
                    <select name="reason" aria-label="Şikâyet nedeni"><option value="spam">İstenmeyen içerik</option><option value="abuse">Hakaret / taciz</option><option value="hate">Nefret söylemi</option><option value="other">Diğer</option></select>
                    <input type="text" name="details" maxlength="1000" placeholder="Açıklama (isteğe bağlı)" aria-label="Şikâyet açıklaması">
                    <button class="comment-action comment-report-button" type="submit" title="Şikâyet et" aria-label="Şikâyet et"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 21V4m0 1h12l-2 4 2 4H5" /></svg></button>
                </form>
            @endif
        @else
            <a class="comment-action" href="{{ route('login') }}">👍 {{ $comment->likes_count }}</a><a class="comment-action" href="{{ route('login') }}">👎 {{ $comment->dislikes_count }}</a>
            @if($comment->replies_count > 0)<button type="button" class="comment-action comment-replies-toggle" data-toggle-replies data-reply-count="{{ $comment->replies_count }}" aria-controls="{{ $repliesPanelId }}" aria-expanded="false" data-replies-url="{{ route('comments.replies', $comment) }}">Yanıtları gör ({{ $comment->replies_count }})</button>@endif
            <a class="comment-action" href="{{ route('login') }}">Giriş yapıp yanıtla</a>
        @endauth
    </div>

    @auth
        @if((int) $comment->user_id === (int) auth()->id())
            <form id="{{ $editPanelId }}" class="comment-inline-form" method="post" action="{{ route('comments.update', $comment) }}" @if(session('comment_rejected_target') === 'edit:'.$comment->id) @else hidden @endif data-swal-confirm="Yorumunuz güncellensin mi?" data-swal-title="Yorumu güncelle">
                @csrf @method('put')<textarea name="body" rows="3" maxlength="3000" required>{{ session('comment_rejected_target') === 'edit:'.$comment->id ? old('body', $comment->body) : $comment->body }}</textarea><button class="button button-primary button-small" type="submit">Kaydet</button>
            </form>
        @endif
        @if($depth < 2)
            <form id="{{ $replyPanelId }}" class="comment-inline-form comment-reply-form" method="post" action="{{ route('blogs.comments.store', $blog->slug) }}" @if(session('comment_rejected_target') === 'reply:'.$comment->id) @else hidden @endif data-swal-confirm="Yanıtınız paylaşılsın mı?" data-swal-title="Yanıtı paylaş">
                @csrf<input type="hidden" name="parent_id" value="{{ $comment->id }}"><textarea name="body" rows="3" maxlength="3000" required placeholder="Bu yoruma yanıt verin…">{{ session('comment_rejected_target') === 'reply:'.$comment->id ? old('body') : '' }}</textarea><div class="comment-form-footer"><div class="comment-emoji-picker">@foreach(['😊','❤️','👍','😂','🎉','🤔'] as $emoji)<button type="button" class="comment-emoji" data-emoji="{{ $emoji }}">{{ $emoji }}</button>@endforeach</div><button class="button button-primary button-small" type="submit">Yanıtla</button></div>
            </form>
        @endif
    @endauth

    @if($comment->replies_count > 0)
        <div id="{{ $repliesPanelId }}" class="comment-replies" hidden>
            <div class="comment-replies-items"></div>
            <div class="comment-infinite-loader" data-next-url="{{ route('comments.replies', $comment) }}" data-initial-url="{{ route('comments.replies', $comment) }}" hidden></div>
            <button class="comment-load-more" type="button" data-load-more hidden>Daha fazla yanıt</button>
            <p class="comment-load-status" aria-live="polite"></p>
        </div>
    @endif
</article>
