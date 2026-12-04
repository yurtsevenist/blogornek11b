@extends('layouts.admin.master')

@section('title', 'Hata detayı')
@section('page-title', 'Hata detayı')

@section('content')
<div class="mb-3"><a href="{{ route('admin.user-errors.index') }}" class="btn btn-secondary btn-sm">← Hata listesine dön</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="card"><div class="card-body d-flex flex-wrap align-items-center gap-2">
    <span class="me-auto">Durum: <strong>{{ ['pending' => 'Bekliyor', 'resolved' => 'Çözüldü', 'archived' => 'Arşiv'][$error->status] ?? $error->status }}</strong></span>
    @if($error->status !== 'resolved')
        <form method="POST" action="{{ route('admin.user-errors.status', $error) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="resolved"><button class="btn btn-success btn-sm">Çözüldü</button></form>
    @endif
    @if($error->status !== 'pending')
        <form method="POST" action="{{ route('admin.user-errors.status', $error) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="pending"><button class="btn btn-outline-warning btn-sm">Bekliyor</button></form>
    @endif
    @if($error->status !== 'archived')
        <form method="POST" action="{{ route('admin.user-errors.status', $error) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="archived"><button class="btn btn-outline-secondary btn-sm">Arşivle</button></form>
    @endif
    <form method="POST" action="{{ route('admin.user-errors.destroy', $error) }}" data-swal-confirm="Bu hata kaydı kalıcı olarak silinecek." data-swal-title="Hata kaydı silinsin mi?" data-swal-button="Evet, sil">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Sil</button></form>
</div></div>
@php
    $errorSummary = implode("\n", array_filter([
        'Hata özeti',
        'Zaman: '.$error->occurred_at->format('d.m.Y H:i:s'),
        'Hata türü: '.$error->exception,
        'Mesaj: '.$error->message,
        'Karşılaşma sayısı: '.($error->occurrence_count ?: 1),
        'İlk görülme: '.$error->occurred_at->format('d.m.Y H:i:s'),
        'Son görülme: '.optional($error->last_seen_at)->format('d.m.Y H:i:s'),
        'İstek: '.$error->method.' '.$error->url,
        'Kullanıcı: '.($error->user ? $error->user->name.' ('.$error->user->email.')' : 'Misafir / silinmiş kullanıcı'),
        'IP: '.($error->ip_address ?: 'Bilinmiyor'),
        'Cihaz / tarayıcı: '.($error->user_agent ?: 'Bilinmiyor'),
        $error->trace ? "Stack trace:\n".implode("\n", array_slice(explode("\n", $error->trace), 0, 12)) : null,
    ]));
@endphp
<div class="card card-outline card-primary">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">YZ için hata özeti</h3>
        <button type="button" class="btn btn-primary btn-sm" id="copy-error-summary">
            <i class="bi bi-clipboard me-1"></i><span>Kopyala</span>
        </button>
    </div>
    <div class="card-body">
        <textarea class="form-control font-monospace small" rows="10" readonly aria-label="Kopyalanacak hata özeti">{{ $errorSummary }}</textarea>
        <div class="form-text">Bu özeti kopyalayıp kullandığınız YZ aracına yapıştırabilirsiniz.</div>
    </div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">{{ class_basename($error->exception) }}</h3></div>
    <div class="card-body">
        <dl class="row">
            <dt class="col-sm-3">Zaman</dt><dd class="col-sm-9">{{ $error->occurred_at->format('d.m.Y H:i:s') }}</dd>
            <dt class="col-sm-3">Kullanıcı</dt><dd class="col-sm-9">{{ $error->user ? $error->user->name.' ('.$error->user->email.')' : 'Misafir / silinmiş kullanıcı' }}</dd>
            <dt class="col-sm-3">IP adresi</dt><dd class="col-sm-9">{{ $error->ip_address ?: 'Bilinmiyor' }}</dd>
            <dt class="col-sm-3">Cihaz / tarayıcı (User-Agent)</dt><dd class="col-sm-9 text-break">{{ $error->user_agent ?: 'Bilinmiyor' }}</dd>
            <dt class="col-sm-3">İstek</dt><dd class="col-sm-9">{{ $error->method }} {{ $error->url }}</dd>
            <dt class="col-sm-3">Hata sınıfı</dt><dd class="col-sm-9 text-break">{{ $error->exception }}</dd>
            <dt class="col-sm-3">Mesaj</dt><dd class="col-sm-9"><pre class="text-wrap mb-0">{{ $error->message }}</pre></dd>
        </dl>
        @if($error->trace)
            <h5>Stack trace</h5>
            <pre class="bg-body-tertiary p-3 rounded text-wrap small">{{ $error->trace }}</pre>
        @endif
    </div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Bu hatayla karşılaşanlar ({{ $error->occurrence_count ?: 1 }})</h3></div>
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Zaman</th><th>Kullanıcı</th><th>IP</th><th>Cihaz / tarayıcı</th><th>İstek</th></tr></thead>
            <tbody>
            @php
                $occurrences = $error->occurrences ?: [[
                    'occurred_at' => $error->occurred_at->toIso8601String(),
                    'user_name' => $error->user ? $error->user->name : null,
                    'user_email' => $error->user ? $error->user->email : null,
                    'ip_address' => $error->ip_address,
                    'user_agent' => $error->user_agent,
                    'method' => $error->method,
                    'url' => $error->url,
                ]];
            @endphp
            @foreach(array_reverse($occurrences) as $occurrence)
                <tr>
                    <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($occurrence['occurred_at'])->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $occurrence['user_name'] ? $occurrence['user_name'].' ('.$occurrence['user_email'].')' : 'Misafir / silinmiş kullanıcı' }}</td>
                    <td>{{ $occurrence['ip_address'] ?: 'Bilinmiyor' }}</td>
                    <td class="text-break small">{{ $occurrence['user_agent'] ?: 'Bilinmiyor' }}</td>
                    <td>{{ $occurrence['method'] }} {{ $occurrence['url'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<script>
document.getElementById('copy-error-summary').addEventListener('click', async function () {
    const button = this;
    const textarea = document.querySelector('textarea[aria-label="Kopyalanacak hata özeti"]');
    const text = textarea.value;
    try {
        await navigator.clipboard.writeText(text);
    } catch (error) {
        textarea.focus();
        textarea.select();
        document.execCommand('copy');
    }
    const label = button.querySelector('span');
    label.textContent = 'Kopyalandı';
    setTimeout(() => label.textContent = 'Kopyala', 1800);
});
</script>
@endsection
