@extends('layouts.admin.master')
@section('title', 'Blog yazısını düzenle')
@section('page-title', 'Blog yazısını düzenle')
@section('content')
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('admin.blogs.update', $blog) }}">@csrf @method('PUT')
        @include('admin.blogs._form')
        <button class="btn btn-primary">Değişiklikleri kaydet</button>
        <a href="{{ route('admin.blogs.index') }}" class="btn btn-secondary">İptal</a>
    </form>
</div></div>
@endsection
