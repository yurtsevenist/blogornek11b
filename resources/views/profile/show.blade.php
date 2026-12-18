@extends('layouts.master')
@section('title', $isOwner ? 'Profilim' : 'Yorumları · '.$user->name)
@section('content')
<main id="main-content" class="wrap interior-page profile-page">
    <header class="page-intro"><span class="eyebrow">{{ $isOwner ? 'HESABIM' : 'KULLANICI PROFİLİ' }}</span><h1>{{ $isOwner ? 'Profilim' : $user->name }}</h1><p>{{ $isOwner ? 'Blog yazılarına yaptığınız yorumları buradan görüntüleyebilirsiniz.' : $user->name.' kullanıcısının herkese açık yorumları.' }}</p></header>
    <section class="profile-comments"><h2>Yorumlar <span>({{ $comments->total() }})</span></h2>
        @forelse($comments as $comment)
            <article class="profile-comment-card"><p>{{ $comment->body }}</p><div><a href="{{ route('blogs.show', $comment->blog->slug) }}#comment-{{ $comment->id }}">{{ $comment->blog->title }}</a><span class="profile-comment-meta">{{ $comment->status === 'hidden' ? 'Yönetici tarafından gizlendi · ' : '' }}{{ $comment->created_at->format('d.m.Y H:i') }}</span></div>
                @if($isOwner)
                    <div class="profile-comment-actions"><button type="button" class="btn btn-sm btn-outline-primary" data-profile-edit="profile-edit-{{ $comment->id }}">Düzenle</button><form method="post" action="{{ route('comments.destroy', $comment) }}" data-swal-confirm="Bu yorum silinsin mi?" data-swal-title="Yorum silinsin mi?" data-swal-button="Evet, sil">@csrf @method('delete')<button class="btn btn-sm btn-outline-danger">Sil</button></form></div>
                    <form id="profile-edit-{{ $comment->id }}" class="profile-edit-form" method="post" action="{{ route('comments.update', $comment) }}" @if(session('comment_rejected_target') === 'edit:'.$comment->id) @else hidden @endif data-swal-confirm="Yorumunuz güncellensin mi?" data-swal-title="Yorumu güncelle">@csrf @method('put')<textarea name="body" rows="3" maxlength="3000" required>{{ session('comment_rejected_target') === 'edit:'.$comment->id ? old('body', $comment->body) : $comment->body }}</textarea><button class="btn btn-sm btn-primary">Kaydet</button></form>
                @endif
            </article>
        @empty
            <p>Henüz görünür yorumunuz yok.</p>
        @endforelse
        {{ $comments->links('pagination.blog') }}
    </section>
</main>
@endsection
@if($isOwner)
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-profile-edit]').forEach(function (button) {
            button.addEventListener('click', function () {
                const form = document.getElementById(button.dataset.profileEdit);
                if (form) form.hidden = !form.hidden;
            });
        });
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('form[data-swal-confirm]');
            if (!form || form.dataset.confirmed === 'true') return;
            event.preventDefault();
            Swal.fire({title: form.dataset.swalTitle || 'Emin misiniz?', text: form.dataset.swalConfirm, icon: 'question', showCancelButton: true, confirmButtonText: form.dataset.swalButton || 'Evet, devam et', cancelButtonText: 'Vazgeç', reverseButtons: true}).then(function (result) {
                if (result.isConfirmed) { form.dataset.confirmed = 'true'; HTMLFormElement.prototype.submit.call(form); }
            });
        });
        @if(session('comment_filter_error'))
            Swal.fire({icon: 'warning', title: 'Yorum güncellenemedi', text: @json(session('comment_filter_error'))});
        @elseif(session('comment_notice'))
            Swal.fire({icon: 'success', title: 'Tamamlandı', text: @json(session('comment_notice'))});
        @endif
    });
    </script>
    @endpush
@endif
