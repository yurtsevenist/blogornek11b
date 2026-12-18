@extends('layouts.master')

@section('title', 'Bildirimler')

@section('content')
<section class="container py-5" style="max-width: 900px">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h2 mb-1">Bildirimler</h1><p class="text-muted mb-0">Okunmamış: {{ $unreadCount }}</p></div>
        @if($unreadCount)
            <form method="post" action="{{ route('notifications.read-all') }}">@csrf @method('PATCH')<button class="btn btn-outline-primary" type="submit">Tümünü okundu işaretle</button></form>
        @endif
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @forelse($notifications as $notification)
        @php($data = $notification->data)
        <article class="card mb-3 {{ $notification->read_at ? '' : 'border-primary' }}">
            <div class="card-body d-flex gap-3 align-items-start">
                <i class="bi {{ $data['icon'] ?? 'bi-bell' }} fs-4 text-primary" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap justify-content-between gap-2"><h2 class="h5 mb-1">{{ $data['title'] ?? 'Bildirim' }}</h2><small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small></div>
                    <p class="mb-2">{{ $data['message'] ?? '' }}</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-primary" href="{{ route('notifications.open', $notification->id) }}">{{ ! $notification->read_at && !empty($data['url']) ? 'Görüntüle' : 'Aç' }}</a>
                        @if(!$notification->read_at)<form method="post" action="{{ route('notifications.read', $notification->id) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">Okundu</button></form>@endif
                        <form method="post" action="{{ route('notifications.destroy', $notification->id) }}" data-swal-confirm="Bu bildirim silinecek." data-swal-title="Bildirimi sil" data-swal-button="Sil">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                    </div>
                </div>
            </div>
        </article>
    @empty
        <div class="alert alert-light border">Henüz bildiriminiz yok.</div>
    @endforelse
    <div class="mt-4">{{ $notifications->links() }}</div>
</section>
@endsection
