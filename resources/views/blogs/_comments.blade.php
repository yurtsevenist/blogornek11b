<section id="comments" class="comments-section">
    <div class="comments-heading"><div><span class="eyebrow">SOHBETE KATIL</span><h2>Yorumlar <span>({{ number_format($commentCount) }})</span></h2></div></div>

    @if(auth()->check())
        <form class="comment-form" method="post" action="{{ route('blogs.comments.store', $blog->slug) }}" data-swal-confirm="Yorumunuz paylaşılsın mı?" data-swal-title="Yorumu paylaş">
            @csrf
            <textarea name="body" rows="4" maxlength="3000" required placeholder="Düşüncenizi yazın…">{{ session('comment_rejected_target') === 'new' || !session('comment_rejected_target') ? old('body') : '' }}</textarea>
            <div class="comment-form-footer"><div class="comment-emoji-picker" aria-label="Yorumunuza emoji ekleyin">@foreach(['😊','❤️','👍','😂','🎉','🤔'] as $emoji)<button type="button" class="comment-emoji" data-emoji="{{ $emoji }}" aria-label="{{ $emoji }} ekle">{{ $emoji }}</button>@endforeach</div><button class="button button-primary" type="submit">Yorumu gönder</button></div>
        </form>
    @else
        <div class="comment-login-prompt"><p>Yorum yazmak ve tepki bırakmak için giriş yapın.</p><a class="button button-primary" href="{{ route('login') }}">Giriş yap</a> <a class="text-link" href="{{ route('register') }}">Hesap oluştur</a></div>
    @endif

    <div class="comment-list" id="comment-list">
        @include('blogs._comment-items', ['comments' => $comments, 'blog' => $blog, 'depth' => 0])
        @if($comments->isEmpty())<p class="comments-empty">Henüz yorum yok. İlk yorumu siz yazın.</p>@endif
    </div>
    <div id="comment-list-loader" class="comment-infinite-loader" data-next-url="{{ $commentsNextUrl }}" aria-hidden="true"></div>
    <button class="comment-load-more" type="button" data-load-more @if(!$commentsNextUrl) hidden @endif>Daha fazla yorum</button>
    <p class="comment-load-status" id="comment-load-status" aria-live="polite"></p>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('comments');
    const rootLoader = document.getElementById('comment-list-loader');
    const rootButton = root.querySelector('[data-load-more]');
    const rootStatus = document.getElementById('comment-load-status');

    async function loadNext(container, loader, button, status, isFirstLoad) {
        const url = isFirstLoad ? loader.dataset.initialUrl : loader.dataset.nextUrl;
        if (!url || loader.dataset.loading === 'true') return;
        loader.dataset.loading = 'true';
        if (button) button.disabled = true;
        if (status) status.textContent = 'Yükleniyor…';
        try {
            const response = await fetch(url, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            if (!response.ok) throw new Error('Yorumlar yüklenemedi.');
            const result = await response.json();
            const items = container.classList.contains('comment-replies')
                ? container.querySelector('.comment-replies-items')
                : document.getElementById('comment-list');
            if (result.html) items.insertAdjacentHTML('beforeend', result.html);
            loader.dataset.nextUrl = result.next_url || '';
            loader.dataset.loaded = 'true';
            if (status) status.textContent = '';
            if (button) {
                button.disabled = false;
                button.hidden = !result.next_url;
            }
            if (!result.next_url) {
                loader.hidden = true;
                if (observer) observer.unobserve(loader);
            } else if (observer) {
                observer.observe(loader);
            }
        } catch (error) {
            if (button) { button.disabled = false; button.hidden = false; }
            if (status) status.textContent = error.message || 'Yorumlar yüklenirken hata oluştu.';
        } finally {
            loader.dataset.loading = 'false';
        }
    }

    const observer = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            const loader = entry.target;
            const replyContainer = loader.closest('.comment-replies');
            if (replyContainer) {
                loadNext(replyContainer, loader, replyContainer.querySelector('[data-load-more]'), replyContainer.querySelector('.comment-load-status'), loader.dataset.loaded !== 'true');
            } else {
                loadNext(root, loader, rootButton, rootStatus, false);
            }
        });
    }, {rootMargin: '320px 0px'}) : null;
    if (rootLoader.dataset.nextUrl && observer) observer.observe(rootLoader);

    document.addEventListener('click', function (event) {
        const emojiButton = event.target.closest('.comment-emoji');
        if (emojiButton) {
            const textarea = emojiButton.closest('form')?.querySelector('textarea[name="body"]');
            if (textarea) {
                textarea.setRangeText(emojiButton.dataset.emoji, textarea.selectionStart, textarea.selectionEnd, 'end');
                textarea.focus();
            }
            return;
        }

        const editButton = event.target.closest('[data-comment-edit-toggle]');
        if (editButton) {
            const panel = document.getElementById(editButton.dataset.commentEditToggle);
            if (panel) panel.hidden = !panel.hidden;
            return;
        }

        const replyButton = event.target.closest('[data-comment-reply-toggle]');
        if (replyButton) {
            const panel = document.getElementById(replyButton.dataset.commentReplyToggle);
            if (panel) panel.hidden = !panel.hidden;
            return;
        }

        const quoteButton = event.target.closest('[data-quote-comment]');
        if (quoteButton) {
            const card = quoteButton.closest('.comment-card');
            const replyForm = card?.querySelector('.comment-reply-form');
            const textarea = replyForm?.querySelector('textarea[name="body"]');
            const quoteText = card?.querySelector('[data-comment-quote-text]')?.textContent.trim();
            if (replyForm && textarea && quoteText) {
                replyForm.hidden = false;
                const quotedLines = quoteText.split('\n').map((line, index) => (index === 0 ? '> ' + quoteButton.dataset.quoteAuthor + ': ' : '> ') + line).join('\n');
                textarea.value = quotedLines + '\n\n' + textarea.value;
                textarea.focus();
            }
            return;
        }

        const repliesToggle = event.target.closest('[data-toggle-replies]');
        if (repliesToggle) {
            const panel = document.getElementById(repliesToggle.getAttribute('aria-controls'));
            if (!panel) return;
            panel.hidden = !panel.hidden;
            const card = repliesToggle.closest('.comment-card');
            card.querySelectorAll('[data-toggle-replies]').forEach(function (toggle) {
                toggle.setAttribute('aria-expanded', String(!panel.hidden));
                if (toggle.classList.contains('comment-body-expand')) {
                    toggle.setAttribute('aria-label', panel.hidden ? 'Yanıtları gör' : 'Yanıtları gizle');
                } else {
                    toggle.textContent = panel.hidden ? 'Yanıtları gör (' + toggle.dataset.replyCount + ')' : 'Yanıtları gizle';
                }
            });
            if (!panel.hidden) {
                const loader = panel.querySelector('.comment-infinite-loader');
                const button = panel.querySelector('[data-load-more]');
                loader.hidden = false;
                if (loader.dataset.loaded !== 'true') {
                    loader.dataset.nextUrl = loader.dataset.initialUrl;
                    loadNext(panel, loader, button, panel.querySelector('.comment-load-status'), true);
                } else if (loader.dataset.nextUrl && observer) {
                    observer.observe(loader);
                }
            }
            return;
        }

        const moreButton = event.target.closest('[data-load-more]');
        if (moreButton) {
            const panel = moreButton.closest('.comment-replies') || root;
            const loader = panel.querySelector('.comment-infinite-loader');
            const status = panel.querySelector('.comment-load-status');
            loadNext(panel, loader, moreButton, status, false);
        }
    });

    document.addEventListener('submit', function (event) {
        const form = event.target.closest('form[data-swal-confirm]');
        if (!form || form.dataset.confirmed === 'true') return;
        event.preventDefault();
        Swal.fire({title: form.dataset.swalTitle || 'Emin misiniz?', text: form.dataset.swalConfirm, icon: form.dataset.swalIcon || 'question', showCancelButton: true, confirmButtonText: form.dataset.swalButton || 'Evet, devam et', cancelButtonText: 'Vazgeç', reverseButtons: true}).then(function (result) {
            if (result.isConfirmed) { form.dataset.confirmed = 'true'; HTMLFormElement.prototype.submit.call(form); }
        });
    });

    @if(session('comment_filter_error'))
        Swal.fire({icon: 'warning', title: 'Yorum gönderilemedi', text: @json(session('comment_filter_error'))});
    @elseif(session('comment_notice'))
        Swal.fire({icon: 'success', title: 'Tamamlandı', text: @json(session('comment_notice'))});
    @elseif($errors->any())
        Swal.fire({icon: 'warning', title: 'Yorum kontrolü', text: @json($errors->first('body') ?: $errors->first())});
    @endif
});
</script>
@endpush
