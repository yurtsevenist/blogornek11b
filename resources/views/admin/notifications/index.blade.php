@extends('layouts.admin.master')

@section('title', 'Bildirimler')
@section('page-title', 'Bildirimler')

@section('content')
<div class="row g-4">
    <div class="col-12 col-xl-5">
        <div class="card card-primary card-outline">
            <div class="card-header"><h3 class="card-title">Yeni bildirim oluştur</h3></div>
            <form method="post" action="{{ route('admin.notifications.send') }}" data-swal-confirm="Bildirim seçilen kanallarda yayınlanacak." data-swal-title="Bildirimi yayınla" data-swal-icon="question" data-swal-button="Yayınla" data-swal-color="#0d6efd">
                @csrf
                <div class="card-body">
                    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-warning">{{ session('error') }}</div>@endif
                    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                    <p class="text-muted">Bildirimi kullanıcılara, web üst bandında veya her iki kanalda yayınlayın.</p>
                    <div class="mb-3"><label class="form-label" for="title">Başlık</label><input class="form-control" id="title" name="title" maxlength="150" value="{{ old('title', $webBanner->title ?? '') }}" required></div>
                    <div class="mb-3"><label class="form-label" for="message">Metin</label><textarea class="form-control" id="message" name="message" rows="4" maxlength="2000" required>{{ old('message', $webBanner->message ?? '') }}</textarea></div>
                    <div class="mb-3"><label class="form-label" for="channel">Yayın kanalı</label><select class="form-select" id="channel" name="channel"><option value="users" @selected(old('channel', 'users') === 'users')>Kullanıcılara bildirim</option><option value="banner" @selected(old('channel') === 'banner')>Web üst bant</option><option value="both" @selected(old('channel') === 'both')>Her ikisi</option></select></div>
                    <div class="row"><div class="col-md-6 mb-3"><label class="form-label" for="category">Tür</label><select class="form-select" id="category" name="category"><option value="message">Mesaj</option><option value="feature">Yeni özellik</option><option value="blog">Blog</option><option value="system">Sistem</option></select></div>
                    <div class="col-md-6 mb-3"><label class="form-label" for="audience">Alıcılar</label><select class="form-select" id="audience" name="audience"><option value="all">Tüm kullanıcılar</option><option value="kullanıcı">Kullanıcılar</option><option value="editör">Editörler</option><option value="yönetici">Yöneticiler</option></select></div></div>
                    <div class="mb-3"><label class="form-label" for="url">Bağlantı (isteğe bağlı)</label><input class="form-control" id="url" name="url" type="text" value="{{ old('url', $webBanner->url ?? '') }}" placeholder="/blog-yazilarim veya https://ornek.com"><small class="form-text text-muted">Site içi yol veya http:// ya da https:// adresi kullanabilirsiniz.</small></div>
                    <div class="mb-3"><label class="form-label" for="icon">Web bant ikonu (Bootstrap sınıfı)</label><input class="form-control" id="icon" name="icon" value="{{ old('icon', $webBanner->icon ?? 'bi-info-circle') }}" placeholder="bi-info-circle" required></div>
                    <div class="row"><div class="col-md-6 mb-3"><label class="form-label" for="starts-at">Bant başlangıç tarihi</label><input class="form-control" id="starts-at" type="datetime-local" name="starts_at" value="{{ old('starts_at', isset($webBanner->starts_at) ? $webBanner->starts_at->format('Y-m-d\\TH:i') : '') }}"></div><div class="col-md-6 mb-3"><label class="form-label" for="ends-at">Bant bitiş tarihi</label><input class="form-control" id="ends-at" type="datetime-local" name="ends_at" value="{{ old('ends_at', isset($webBanner->ends_at) ? $webBanner->ends_at->format('Y-m-d\\TH:i') : '') }}"></div></div>
                    <div class="form-check"><input class="form-check-input" id="banner-active" type="checkbox" name="banner_active" value="1" @checked(old('banner_active', $webBanner->is_active ?? true))><label class="form-check-label" for="banner-active">Web üst bant bildirimi yayında</label></div>
                </div>
                <div class="card-footer"><button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i> Bildirimi yayınla</button></div>
            </form>
        </div>
    </div>
    <div class="col-12 col-xl-7">
        <div class="card card-secondary card-outline mb-4">
            <div class="card-header"><h3 class="card-title">Gönderim raporları</h3></div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Bildirim</th><th>Alıcı</th><th>Okuyan</th><th></th></tr></thead><tbody>
                @forelse($campaigns as $campaign)
                    <tr><td><strong>{{ $campaign->title }}</strong><div class="small text-muted">{{ $campaign->created_at->format('d.m.Y H:i') }}</div></td><td>{{ $campaign->recipient_count }}</td><td>{{ $campaign->read_count }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.notifications.report', $campaign->id) }}">Rapor</a></td></tr>
                @empty<tr><td colspan="4" class="text-center text-muted p-3">Henüz gönderim raporu yok.</td></tr>@endforelse
            </tbody></table></div></div>
            <div class="card-footer">{{ $campaigns->links() }}</div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-0">Yönetici bildirimleri</h2><small class="text-muted">Okunmamış: {{ $unreadCount }}</small></div>
            @if($unreadCount)<form method="post" action="{{ route('admin.notifications.read-all') }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary">Tümünü okundu yap</button></form>@endif
        </div>
        <form method="get" action="{{ route('admin.notifications.index') }}" class="card card-body mb-3"><div class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label" for="filter-q">Başlıkta ara</label><input class="form-control" id="filter-q" name="q" value="{{ request('q') }}"></div>
            <div class="col-md-3"><label class="form-label" for="filter-category">Tür</label><select class="form-select" id="filter-category" name="category"><option value="">Tümü</option>@foreach(['message' => 'Mesaj', 'feature' => 'Yeni özellik', 'blog' => 'Blog', 'system' => 'Sistem'] as $value => $label)<option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label" for="filter-status">Durum</label><select class="form-select" id="filter-status" name="status"><option value="">Tümü</option><option value="unread" @selected(request('status') === 'unread')>Okunmamış</option><option value="read" @selected(request('status') === 'read')>Okunmuş</option></select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary">Filtrele</button><a class="btn btn-outline-secondary" href="{{ route('admin.notifications.index') }}">Temizle</a></div>
        </div></form>
        <form id="bulk-delete-form" method="post" action="{{ route('admin.notifications.bulk-delete') }}" data-swal-confirm="Seçili bildirimler kalıcı olarak silinecek." data-swal-title="Bildirimleri sil" data-swal-button="Sil" data-swal-color="#dc3545">@csrf</form>
        <div class="d-flex align-items-center gap-2 mb-3"><button type="submit" form="bulk-delete-form" class="btn btn-sm btn-outline-danger">Seçilileri sil</button><button type="button" class="btn btn-sm btn-outline-secondary" id="select-all-notifications">Bu sayfayı seç</button></div>
        @forelse($notifications as $notification)
            @php($data = $notification->data)
            <div class="card mb-3 {{ $notification->read_at ? '' : 'border-primary' }}"><div class="card-body d-flex gap-3">
                <input class="form-check-input notification-select" type="checkbox" name="selected[]" value="{{ $notification->id }}" form="bulk-delete-form" aria-label="{{ $data['title'] ?? 'Bildirim' }} seç">
                <i class="bi {{ $data['icon'] ?? 'bi-bell' }} fs-4 text-primary"></i><div class="flex-grow-1">
                    <div class="d-flex justify-content-between gap-2"><strong>{{ $data['title'] ?? 'Bildirim' }}</strong><small class="text-body-secondary">{{ $notification->created_at->diffForHumans() }}</small></div>
                    <p class="mb-2">{{ $data['message'] ?? '' }}</p><div class="d-flex gap-2">
                        <a class="btn btn-sm btn-primary" href="{{ route('admin.notifications.open', $notification->id) }}">Aç</a>
                        @if(!$notification->read_at)<form method="post" action="{{ route('admin.notifications.read', $notification->id) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">Okundu</button></form>@endif
                        <form method="post" action="{{ route('admin.notifications.destroy', $notification->id) }}" data-swal-confirm="Bu bildirim silinecek." data-swal-title="Bildirimi sil" data-swal-button="Sil">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                    </div>
                </div>
            </div></div>
        @empty<div class="alert alert-light border">Henüz yönetici bildirimi yok.</div>@endforelse
        {{ $notifications->links() }}
        <script>document.getElementById('select-all-notifications')?.addEventListener('click', function () { document.querySelectorAll('.notification-select').forEach(function (checkbox) { checkbox.checked = true; }); });</script>
    </div>
</div>
@endsection
