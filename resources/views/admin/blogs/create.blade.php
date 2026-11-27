@extends('layouts.admin.master')
@section('title', 'Yeni blog yazısı')
@section('page-title', 'Yeni blog yazısı')
@section('content')
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('admin.blogs.store') }}">@csrf
        @include('admin.blogs._form')
        <button class="btn btn-primary">Yazıyı ekle</button>
        <a href="{{ route('admin.blogs.index') }}" class="btn btn-secondary">İptal</a>
    </form>
</div></div>
@endsection
