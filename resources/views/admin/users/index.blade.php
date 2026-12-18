@extends('layouts.admin.master')
@section('title', 'Kullanıcı yönetimi')
@section('page-title', 'Kullanıcı yönetimi')
@section('content')
@php
    $maxRegistrations = max(1, (int) ($registrationCounts->max() ?? 0));
    $maxVisits = max(1, (int) ($visitCounts->max() ?? 0));
@endphp
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="row">
    <div class="col-xl-3 col-md-6"><div class="small-box text-bg-primary"><div class="inner"><h3>{{ number_format($registrationsToday) }}</h3><p>Bugünkü kayıtlar</p></div><i class="small-box-icon bi bi-person-plus"></i></div></div>
    <div class="col-xl-3 col-md-6"><div class="small-box text-bg-success"><div class="inner"><h3>{{ number_format($visitsToday) }}</h3><p>Bugünkü sayfa ziyareti</p></div><i class="small-box-icon bi bi-eye"></i></div></div>
    <div class="col-xl-3 col-md-6"><div class="small-box text-bg-info"><div class="inner"><h3>{{ number_format($uniqueVisitorsToday) }}</h3><p>Bugünkü farklı oturum</p></div><i class="small-box-icon bi bi-person-lines-fill"></i></div></div>
    <div class="col-xl-3 col-md-6"><div class="small-box text-bg-warning"><div class="inner"><h3>{{ number_format($suspendedCount) }}</h3><p>Askıya alınmış kullanıcı</p></div><i class="small-box-icon bi bi-person-slash"></i></div></div>
</div>

<div class="row">
    <div class="col-xl-6"><div class="card"><div class="card-header"><h3 class="card-title">Son 14 gün · kayıtlar ve ziyaretler</h3></div><div class="card-body table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Tarih</th><th>Kayıt</th><th style="width:45%">Günlük kayıt dağılımı</th><th>Ziyaret</th></tr></thead><tbody>
        @foreach($days as $day)
            @php($registrations = (int) ($registrationCounts[$day->toDateString()] ?? 0))
            <tr><td>{{ $day->format('d.m.Y') }}</td><td>{{ number_format($registrations) }}</td><td><div class="progress" style="height:8px"><div class="progress-bar bg-primary" style="width:{{ round($registrations / $maxRegistrations * 100) }}%"></div></div></td><td>{{ number_format((int) ($visitCounts[$day->toDateString()] ?? 0)) }}</td></tr>
        @endforeach
    </tbody></table></div></div></div>
    <div class="col-xl-6"><div class="card"><div class="card-header"><h3 class="card-title">Son 14 gün · sayfa ziyaretleri</h3></div><div class="card-body table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Tarih</th><th>Ziyaret</th><th style="width:65%">Günlük ziyaret dağılımı</th></tr></thead><tbody>
        @foreach($days as $day)
            @php($visitsForDay = (int) ($visitCounts[$day->toDateString()] ?? 0))
            <tr><td>{{ $day->format('d.m.Y') }}</td><td>{{ number_format($visitsForDay) }}</td><td><div class="progress" style="height:8px"><div class="progress-bar bg-success" style="width:{{ round($visitsForDay / $maxVisits * 100) }}%"></div></div></td></tr>
        @endforeach
    </tbody></table></div></div></div>
</div>

<div class="row">
    <div class="col-xl-6"><div class="card"><div class="card-header"><h3 class="card-title">En çok ziyaret edilen sayfalar · 14 gün</h3></div><div class="card-body p-0"><table class="table table-hover mb-0"><thead><tr><th>Sayfa</th><th class="text-end">Ziyaret</th></tr></thead><tbody>@forelse($topPages as $page)<tr><td class="text-break">{{ $page->path === '' ? '/' : '/'.$page->path }}</td><td class="text-end">{{ number_format($page->visits) }}</td></tr>@empty<tr><td colspan="2" class="text-center text-body-secondary p-3">Henüz ziyaret kaydı yok.</td></tr>@endforelse</tbody></table></div></div></div>
    <div class="col-xl-6"><div class="card"><div class="card-header"><h3 class="card-title">En çok okunan bloglar · 14 gün</h3></div><div class="card-body p-0"><table class="table table-hover mb-0"><thead><tr><th>Yazı</th><th class="text-end">Ziyaret</th></tr></thead><tbody>@forelse($topBlogs as $blog)<tr><td><a href="{{ route('blogs.show', $blog->slug) }}" target="_blank">{{ $blog->title }}</a></td><td class="text-end">{{ number_format($blog->visits) }}</td></tr>@empty<tr><td colspan="2" class="text-center text-body-secondary p-3">Henüz blog ziyareti yok.</td></tr>@endforelse</tbody></table></div></div></div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Kullanıcılar</h3><span class="badge text-bg-secondary ms-2">{{ number_format($users->total()) }} kayıt</span></div>
    <div class="card-body border-bottom">
        <form method="get" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label" for="user-search">Ad veya e-posta</label><input id="user-search" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Kullanıcı ara"></div>
            <div class="col-md-3"><label class="form-label" for="user-role">Yetki</label><select id="user-role" class="form-select" name="role"><option value="">Tüm roller</option>@foreach(['yönetici' => 'Yönetici', 'editör' => 'Editör', 'kullanıcı' => 'Kullanıcı'] as $value => $label)<option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label" for="user-status">Durum</label><select id="user-status" class="form-select" name="status"><option value="">Tümü</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Etkin</option><option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Askıda</option></select></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">Filtrele</button><a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Temizle</a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Kullanıcı</th><th>Yetki</th><th>Durum</th><th>Kayıt</th><th>Son giriş</th><th>Ziyaret</th><th>Yorum</th><th></th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td><strong>{{ $user->name }}</strong><div class="small text-body-secondary">{{ $user->email }}</div></td><td>{{ ucfirst($user->role) }}</td><td><span class="badge {{ $user->is_suspended ? 'text-bg-danger' : 'text-bg-success' }}">{{ $user->is_suspended ? 'Askıda' : 'Etkin' }}</span></td><td class="text-nowrap">{{ $user->created_at->format('d.m.Y H:i') }}</td><td class="text-nowrap">{{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td><td>{{ number_format($user->page_visits_count) }}</td><td>{{ number_format($user->blog_comments_count) }}</td><td><a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary">Detay</a></td></tr>
        @empty
            <tr><td colspan="8" class="text-center text-body-secondary py-4">Filtreye uygun kullanıcı bulunamadı.</td></tr>
        @endforelse
    </tbody></table></div>
    <div class="card-footer">{{ $users->links() }}</div>
</div>
@endsection
