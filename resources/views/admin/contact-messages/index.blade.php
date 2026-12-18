@extends('layouts.admin.master')

@section('title', 'Kullanıcı mesajları')
@section('page-title', 'Kullanıcı mesajları')

@section('content')
<div class="card">
    <div class="card-header"><h3 class="card-title">Gelen mesajlar</h3><span class="badge text-bg-warning float-end">Okunmamış: {{ $unreadCount }}</span></div>
    @if(session('success'))<div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>@endif
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Tarih</th><th>Gönderen</th><th>Mesaj</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse($messages as $contactMessage)
                <tr class="{{ $contactMessage->read_at ? '' : 'fw-semibold' }}">
                    <td class="text-nowrap">{{ $contactMessage->created_at->format('d.m.Y H:i') }}</td>
                    <td>{{ $contactMessage->name }}<div class="small text-body-secondary">{{ $contactMessage->email }}</div></td>
                    <td>{{ \Illuminate\Support\Str::limit($contactMessage->message, 110) }}</td>
                    <td><span class="badge {{ $contactMessage->replied_at ? 'text-bg-success' : ($contactMessage->read_at ? 'text-bg-secondary' : 'text-bg-warning') }}">{{ $contactMessage->replied_at ? 'Yanıtlandı' : ($contactMessage->read_at ? 'Okundu' : 'Yeni') }}</span></td>
                    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.contact-messages.show', $contactMessage) }}">Oku / yanıtla</a>
                        <form class="d-inline" method="post" action="{{ route('admin.contact-messages.destroy', $contactMessage) }}" data-swal-confirm="Bu mesaj kalıcı olarak silinecek." data-swal-title="Mesaj silinsin mi?" data-swal-button="Evet, sil">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Sil</button></form>
                    </td>
                </tr>
            @empty<tr><td colspan="5" class="text-center text-body-secondary py-4">Henüz mesaj gelmedi.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @if($messages->hasPages())<div class="card-footer">{{ $messages->links() }}</div>@endif
</div>
@endsection
