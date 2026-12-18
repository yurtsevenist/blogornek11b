@extends('layouts.admin.master')

@section('title', 'Mesajı görüntüle')
@section('page-title', 'Mesajı görüntüle')

@section('content')
<div class="mb-3"><a href="{{ route('admin.contact-messages.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Mesaj listesi</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="card card-outline card-primary">
    <div class="card-header"><h3 class="card-title">{{ $contactMessage->name }} tarafından gönderildi</h3><span class="float-end text-body-secondary">{{ $contactMessage->created_at->format('d.m.Y H:i') }}</span></div>
    <div class="card-body">
        <dl class="row mb-4"><dt class="col-sm-2">E-posta</dt><dd class="col-sm-10"><a href="mailto:{{ $contactMessage->email }}">{{ $contactMessage->email }}</a></dd>
            @if($contactMessage->phone)<dt class="col-sm-2">Telefon</dt><dd class="col-sm-10">{{ $contactMessage->phone }}</dd>@endif
            <dt class="col-sm-2">Hesap</dt><dd class="col-sm-10">{{ $contactMessage->user ? $contactMessage->user->name.' (bildirim gönderilebilir)' : 'Üye girişi olmadan gönderildi' }}</dd>
        </dl>
        <h4 class="h6">Mesaj</h4><div class="p-3 bg-body-tertiary rounded" style="white-space: pre-wrap">{{ $contactMessage->message }}</div>
        @if($contactMessage->admin_reply)<h4 class="h6 mt-4">Önceki yanıt · {{ optional($contactMessage->replied_at)->format('d.m.Y H:i') }}</h4><div class="p-3 border rounded" style="white-space: pre-wrap">{{ $contactMessage->admin_reply }}</div>@endif
    </div>
</div>
<div class="card card-outline card-success">
    <div class="card-header"><h3 class="card-title">{{ $contactMessage->admin_reply ? 'Yanıtı düzenle' : 'Yanıtla' }}</h3></div>
    <form method="post" action="{{ route('admin.contact-messages.reply', $contactMessage) }}" data-swal-confirm="Yanıt kaydedilecek{{ $contactMessage->user ? ' ve kullanıcının bildirimlerine gönderilecek' : '' }}." data-swal-title="Yanıt gönderilsin mi?" data-swal-icon="question" data-swal-button="Yanıtla" data-swal-color="#198754">
        @csrf<div class="card-body"><label class="form-label" for="reply">Yanıt metni</label><textarea class="form-control" id="reply" name="reply" rows="6" maxlength="5000" required>{{ old('reply', $contactMessage->admin_reply) }}</textarea>
            @error('reply')<div class="text-danger mt-2">{{ $message }}</div>@enderror
        </div><div class="card-footer"><button class="btn btn-success"><i class="bi bi-reply me-1"></i>Yanıtı kaydet ve gönder</button></div>
    </form>
</div>
@endsection
