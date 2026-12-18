@extends('layouts.admin.master')

@section('title', 'Bildirim okuma raporu')
@section('page-title', 'Bildirim okuma raporu')

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center"><div><h3 class="card-title">{{ $campaign->title }}</h3><div class="small text-muted">{{ $campaign->created_at->format('d.m.Y H:i') }} · {{ $campaign->recipient_count }} alıcı</div></div><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.notifications.index') }}">Bildirimlere dön</a></div>
    <div class="card-body"><p>{{ $campaign->message }}</p><div class="row g-3 mb-3"><div class="col-sm-4"><div class="alert alert-light border mb-0">Alıcı: <strong>{{ $campaign->recipient_count }}</strong></div></div><div class="col-sm-4"><div class="alert alert-success mb-0">Okuyan: <strong>{{ $readCount }}</strong></div></div><div class="col-sm-4"><div class="alert alert-warning mb-0">Okumayan: <strong>{{ $campaign->recipient_count - $readCount }}</strong></div></div></div>
        <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Kullanıcı</th><th>E-posta</th><th>Durum</th><th>Okunma zamanı</th></tr></thead><tbody>
            @forelse($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>@if($user->read_at)<span class="badge text-bg-success">Okundu</span>@else<span class="badge text-bg-secondary">Okunmadı</span>@endif</td><td>{{ $user->read_at ? \Illuminate\Support\Carbon::parse($user->read_at)->format('d.m.Y H:i') : '—' }}</td></tr>@empty<tr><td colspan="4" class="text-center">Alıcı kaydı bulunamadı.</td></tr>@endforelse
        </tbody></table></div>
    </div>
    <div class="card-footer">{{ $users->links() }}</div>
</div>
@endsection
