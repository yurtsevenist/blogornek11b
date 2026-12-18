@extends('layouts.admin.master')
@section('title', 'Kullanıcı ayrıntısı')
@section('page-title', 'Kullanıcı ayrıntısı')
@section('content')
<div class="mb-3"><a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">← Kullanıcı listesine dön</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row">
    <div class="col-xl-5">
        <div class="card"><div class="card-header"><h3 class="card-title">Hesap bilgileri</h3><span class="badge {{ $user->is_suspended ? 'text-bg-danger' : 'text-bg-success' }} ms-auto">{{ $user->is_suspended ? 'Askıda' : 'Etkin' }}</span></div><div class="card-body"><dl class="row mb-0">
            <dt class="col-sm-5">Ad soyad</dt><dd class="col-sm-7">{{ $user->name }}</dd><dt class="col-sm-5">E-posta</dt><dd class="col-sm-7">{{ $user->email }}</dd><dt class="col-sm-5">Rol</dt><dd class="col-sm-7">{{ ucfirst($user->role) }}</dd><dt class="col-sm-5">Kayıt tarihi</dt><dd class="col-sm-7">{{ $user->created_at->format('d.m.Y H:i') }}</dd><dt class="col-sm-5">E-posta onayı</dt><dd class="col-sm-7">{{ $user->email_verified_at?->format('d.m.Y H:i') ?? 'Onaylanmadı' }}</dd><dt class="col-sm-5">Son giriş</dt><dd class="col-sm-7">{{ $user->last_login_at?->format('d.m.Y H:i') ?? 'Giriş kaydı yok' }}</dd><dt class="col-sm-5">Son giriş IP</dt><dd class="col-sm-7">{{ $user->last_login_ip ?? '—' }}</dd><dt class="col-sm-5">Son giriş cihazı</dt><dd class="col-sm-7 text-break">{{ $user->last_login_device ?? '—' }}</dd><dt class="col-sm-5">Sayfa ziyareti</dt><dd class="col-sm-7">{{ number_format($user->page_visits_count) }}</dd><dt class="col-sm-5">Yorum</dt><dd class="col-sm-7">{{ number_format($user->blog_comments_count) }}</dd>
        </dl>@if($user->is_suspended && $user->suspension_reason)<div class="alert alert-warning mt-3 mb-0"><strong>Askıya alma nedeni:</strong> {{ $user->suspension_reason }}</div>@endif</div></div>

        <div class="card"><div class="card-header"><h3 class="card-title">Kişisel bilgileri güncelle</h3></div><div class="card-body"><form method="post" action="{{ route('admin.users.details', $user) }}" data-swal-confirm="Ad veya e-posta adresi güncellensin mi?" data-swal-title="Kullanıcı bilgilerini güncelle">@csrf @method('put')
            <div class="mb-3"><label class="form-label" for="user-name">Ad soyad</label><input class="form-control" id="user-name" name="name" required minlength="3" maxlength="100" value="{{ old('name', $user->name) }}"></div>
            <div class="mb-3"><label class="form-label" for="user-email">E-posta</label><input class="form-control" type="email" id="user-email" name="email" required maxlength="255" value="{{ old('email', $user->email) }}"></div>
            <button class="btn btn-primary">Bilgileri kaydet</button>
        </form></div></div>

        <div class="card"><div class="card-header"><h3 class="card-title">Şifre güncelle</h3></div><div class="card-body"><form method="post" action="{{ route('admin.users.password', $user) }}" data-swal-confirm="Bu kullanıcının şifresi yenilensin mi?" data-swal-title="Şifreyi güncelle">@csrf @method('put')
            <div class="mb-3"><label class="form-label" for="user-password">Yeni şifre</label><input class="form-control" type="password" id="user-password" name="password" required minlength="8" maxlength="50" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label" for="user-password-confirmation">Yeni şifre tekrarı</label><input class="form-control" type="password" id="user-password-confirmation" name="password_confirmation" required minlength="8" maxlength="50" autocomplete="new-password"></div>
            <button class="btn btn-primary">Şifreyi kaydet</button>
        </form></div></div>

        @if(auth()->user()->role === 'yönetici' && $user->role !== 'yönetici' && !$user->is_suspended)
            <div class="card border-warning"><div class="card-body"><form method="post" action="{{ route('admin.users.impersonate', $user) }}" data-swal-confirm="Bu kullanıcı hesabına geçip siteyi onun gibi görüntüleyeceksiniz." data-swal-title="Kullanıcı olarak devam edilsin mi?" data-swal-icon="question" data-swal-button="Evet, devam et">@csrf<button class="btn btn-outline-warning"><i class="bi bi-person-fill-gear me-1"></i>Kullanıcı olarak görüntüle</button></form></div></div>
        @endif

        <div class="card"><div class="card-header"><h3 class="card-title">Yetki tanımlama</h3></div><div class="card-body"><form method="post" action="{{ route('admin.users.role', $user) }}" data-swal-confirm="Bu kullanıcının yönetim yetkisi değiştirilsin mi?" data-swal-title="Yetkiyi güncelle">@csrf @method('patch')<label class="form-label" for="role">Kullanıcı rolü</label><div class="input-group"><select class="form-select" name="role" id="role">@foreach(['kullanıcı' => 'Kullanıcı', 'editör' => 'Editör', 'yönetici' => 'Yönetici'] as $value => $label)<option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>@endforeach</select><button class="btn btn-primary">Kaydet</button></div></form></div></div>

        <div class="card"><div class="card-header"><h3 class="card-title">Hesap durumu</h3></div><div class="card-body">
            <form method="post" action="{{ route('admin.users.suspension', $user) }}" data-swal-confirm="{{ $user->is_suspended ? 'Bu hesap yeniden etkinleştirilsin mi?' : 'Bu kullanıcının tüm oturumları kapatılıp hesabı askıya alınsın mı?' }}" data-swal-title="Hesap durumu değiştirilsin mi?">@csrf @method('patch')
                <input type="hidden" name="is_suspended" value="{{ $user->is_suspended ? 0 : 1 }}">
                @if(!$user->is_suspended)<label class="form-label" for="suspension_reason">Askıya alma nedeni (isteğe bağlı)</label><textarea class="form-control mb-3" id="suspension_reason" name="suspension_reason" maxlength="500" rows="2"></textarea>@endif
                <button class="btn {{ $user->is_suspended ? 'btn-success' : 'btn-warning' }}">{{ $user->is_suspended ? 'Askıdan çıkar' : 'Hesabı askıya al' }}</button>
            </form>
            <hr><form method="post" action="{{ route('admin.users.destroy', $user) }}" data-swal-confirm="Kullanıcı hesabı kalıcı olarak silinecek. Kullanıcıya bağlı yorumlar anonim kalacak." data-swal-title="Kullanıcı silinsin mi?" data-swal-icon="warning" data-swal-button="Evet, sil">@csrf @method('delete')<button class="btn btn-outline-danger">Kullanıcıyı sil</button></form>
        </div></div>
    </div>

    <div class="col-xl-7">
        <div class="card"><div class="card-header"><h3 class="card-title">Okuduğu blog yazıları</h3></div><div class="card-body p-0 table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Blog yazısı</th><th>Okuma ziyareti</th><th>Son ziyaret</th></tr></thead><tbody>@forelse($blogReads as $read)<tr><td><a href="{{ route('blogs.show', $read->slug) }}" target="_blank">{{ $read->title }}</a></td><td>{{ number_format($read->visits) }}</td><td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($read->last_visited_at)->format('d.m.Y H:i') }}</td></tr>@empty<tr><td colspan="3" class="text-center text-body-secondary py-4">Henüz blog okuma ziyareti yok.</td></tr>@endforelse</tbody></table></div></div>
        <div class="card"><div class="card-header"><h3 class="card-title">Son sayfa ziyaretleri</h3></div><div class="card-body p-0 table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Tarih</th><th>Sayfa</th><th>Tür</th></tr></thead><tbody>@forelse($visits as $visit)<tr><td class="text-nowrap">{{ $visit->visited_at->format('d.m.Y H:i:s') }}</td><td class="text-break">@if($visit->blog)<a href="{{ route('blogs.show', $visit->blog->slug) }}" target="_blank">{{ $visit->blog->title }}</a>@else/{{ $visit->path }}@endif</td><td>{{ $visit->route_name ?: 'Sayfa' }}</td></tr>@empty<tr><td colspan="3" class="text-center text-body-secondary py-4">Henüz ziyaret kaydı yok.</td>@endforelse</tbody></table></div><div class="card-footer">{{ $visits->links() }}</div></div>
    </div>
</div>
@endsection
