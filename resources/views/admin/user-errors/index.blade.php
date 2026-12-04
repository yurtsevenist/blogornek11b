@extends('layouts.admin.master')

@section('title', 'Kullanıcı hataları')
@section('page-title', 'Kullanıcı hataları')

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2">
        <h3 class="card-title me-auto">Kullanıcı tarafında oluşan sunucu hataları</h3>
        @foreach(['pending' => 'Bekliyor', 'resolved' => 'Çözüldü', 'archived' => 'Arşiv', 'all' => 'Tümü'] as $key => $label)
            <a href="{{ route('admin.user-errors.index', ['status' => $key]) }}" class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
        @endforeach
    </div>
    @if(session('success'))<div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>@endif
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Zaman</th><th>Hata</th><th>Karşılaşma sayısı</th><th>İstek</th><th>IP</th><th>Durum</th><th>İşlemler</th></tr></thead>
            <tbody>
            @forelse($errors as $error)
                <tr>
                    <td class="text-nowrap">{{ $error->occurred_at->format('d.m.Y H:i:s') }}</td>
                    <td><div class="fw-semibold">{{ class_basename($error->exception) }}</div><div class="text-muted small">{{ \Illuminate\Support\Str::limit($error->message, 100) }}</div></td>
                    <td class="text-center">{{ $error->occurrence_count }}</td>
                    <td><span class="badge text-bg-secondary">{{ $error->method }}</span> {{ \Illuminate\Support\Str::limit($error->url, 55) }}</td>
                    <td>{{ $error->ip_address }}</td>
                    <td><span class="badge {{ $error->status === 'resolved' ? 'text-bg-success' : ($error->status === 'archived' ? 'text-bg-secondary' : 'text-bg-warning') }}">{{ ['pending' => 'Bekliyor', 'resolved' => 'Çözüldü', 'archived' => 'Arşiv'][$error->status] ?? $error->status }}</span></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.user-errors.show', $error) }}">Detay</a>
                        @if($error->status !== 'resolved')
                            <form method="POST" action="{{ route('admin.user-errors.status', $error) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="status" value="resolved"><button class="btn btn-sm btn-success">Çözüldü</button></form>
                        @endif
                        @if($error->status !== 'pending')
                            <form method="POST" action="{{ route('admin.user-errors.status', $error) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="status" value="pending"><button class="btn btn-sm btn-outline-warning">Beklet</button></form>
                        @endif
                        @if($error->status !== 'archived')
                            <form method="POST" action="{{ route('admin.user-errors.status', $error) }}" class="d-inline">@csrf @method('PATCH')<input type="hidden" name="status" value="archived"><button class="btn btn-sm btn-outline-secondary">Arşivle</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.user-errors.destroy', $error) }}" class="d-inline" data-swal-confirm="Bu hata kaydı kalıcı olarak silinecek." data-swal-title="Hata kaydı silinsin mi?" data-swal-button="Evet, sil">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Bu filtrede kullanıcı hatası yok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($errors->hasPages())<div class="card-footer">{{ $errors->links() }}</div>@endif
</div>
@endsection
