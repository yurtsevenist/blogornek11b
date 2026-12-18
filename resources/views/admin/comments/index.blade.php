@extends('layouts.admin.master')
@section('title', 'Yorum yönetimi')
@section('page-title', 'Yorum yönetimi')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center"><h3 class="card-title">Yorumlar ve şikâyetler</h3><div class="btn-group btn-group-sm"><a class="btn {{ !$status ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.comments.index') }}">Tümü</a><a class="btn {{ $status === 'visible' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.comments.index', ['status' => 'visible']) }}">Görünür</a><a class="btn {{ $status === 'hidden' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.comments.index', ['status' => 'hidden']) }}">Gizli</a></div></div>
    @if(session('success'))<div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>@endif
    <div class="card-body p-0">
        @forelse($comments as $comment)
            <article class="p-3 border-bottom">
                <div class="d-flex flex-wrap gap-2 justify-content-between"><div><strong>{{ $comment->user?->name ?? 'Silinmiş kullanıcı' }}</strong> · <a href="{{ route('blogs.show', $comment->blog->slug) }}#comments" target="_blank">{{ $comment->blog->title }}</a> · {{ $comment->created_at->format('d.m.Y H:i') }}</div><div><span class="badge {{ $comment->status === 'visible' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $comment->status === 'visible' ? 'Görünür' : 'Gizli' }}</span><span class="badge text-bg-{{ $comment->open_reports_count ? 'danger' : 'light' }}">{{ $comment->open_reports_count }} açık şikâyet</span></div></div>
                <p class="my-2" style="white-space:pre-wrap">{{ $comment->body }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <form method="post" action="{{ route('admin.comments.status', $comment) }}" data-swal-confirm="Yorumun görünürlüğü değiştirilsin mi?" data-swal-title="Yorum durumu">
                        @csrf @method('patch')<input type="hidden" name="status" value="{{ $comment->status === 'visible' ? 'hidden' : 'visible' }}"><button class="btn btn-sm btn-outline-warning" type="submit">{{ $comment->status === 'visible' ? 'Gizle' : 'Yeniden göster' }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.comments.destroy', $comment) }}" data-swal-confirm="Yorum ve ilişkili tepkiler/şikâyetler kalıcı olarak silinecek." data-swal-title="Yorum silinsin mi?" data-swal-button="Evet, sil">
                        @csrf @method('delete')<button class="btn btn-sm btn-outline-danger" type="submit">Sil</button>
                    </form>
                </div>
                @foreach($comment->reports as $report)
                    <div class="mt-2 p-2 rounded bg-body-tertiary small"><strong>Şikâyet: {{ ['spam' => 'İstenmeyen içerik', 'abuse' => 'Hakaret / taciz', 'hate' => 'Nefret söylemi', 'other' => 'Diğer'][$report->reason] ?? $report->reason }}</strong> · {{ $report->user?->name ?? 'Silinmiş kullanıcı' }} · {{ $report->status === 'open' ? 'Açık' : ($report->status === 'reviewed' ? 'İncelendi' : 'Kapatıldı') }}@if($report->details)<p class="mb-1">{{ $report->details }}</p>@endif
                        @if($report->status === 'open')<div class="d-flex gap-2 mt-1"><form method="post" action="{{ route('admin.comments.reports.update', $report) }}" data-swal-confirm="Şikâyeti incelendi olarak işaretleyin?">@csrf @method('patch')<input type="hidden" name="status" value="reviewed"><button class="btn btn-sm btn-outline-success">İncelendi</button></form><form method="post" action="{{ route('admin.comments.reports.update', $report) }}" data-swal-confirm="Şikâyeti kapatın?">@csrf @method('patch')<input type="hidden" name="status" value="dismissed"><button class="btn btn-sm btn-outline-secondary">Kapat</button></form></div>@endif
                    </div>
                @endforeach
            </article>
        @empty
            <p class="p-3 mb-0">Yorum bulunamadı.</p>
        @endforelse
    </div>
    <div class="card-footer">{{ $comments->links() }}</div>
</div>
@endsection
