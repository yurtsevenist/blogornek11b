@extends('layouts.admin.master')

@section('title', 'Blog yazıları')
@section('page-title', 'Blog yazıları')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Tüm blog yazıları</h3>
        <a href="{{ route('admin.blogs.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Yeni yazı</a>
    </div>
    @if (session('success'))<div class="alert alert-success alert-dismissible m-3 mb-0">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr><th>Başlık</th><th>Kategori</th><th>Yazar</th><th>Yayın durumu</th><th>Yayın zamanı ({{ config('app.timezone') }})</th><th class="text-end">İşlemler</th></tr></thead>
            <tbody>
            @forelse ($blogs as $blog)
                <tr>
                    <td><strong>{{ $blog->title }}</strong><div class="small text-body-secondary">{{ $blog->slug }}</div></td>
                    <td>{{ $blog->categories->pluck('name')->join(', ') ?: '—' }}</td>
                    <td>{{ $blog->user?->name ?? '—' }}</td>
                    <td>
                        @if ($blog->is_published && $blog->published_at?->isFuture())
                            <span class="badge text-bg-info">Planlandı</span>
                        @elseif ($blog->is_published)
                            <span class="badge text-bg-success">Yayında</span>
                        @else
                            <span class="badge text-bg-secondary">Yayında değil</span>
                        @endif
                        <form method="POST" action="{{ route('admin.blogs.publication.toggle', $blog) }}" class="mt-2">
                            @csrf @method('PATCH')
                            <div class="form-check form-switch mb-0">
                                <input id="publication-{{ $blog->id }}" class="form-check-input" type="checkbox" role="switch" aria-label="{{ $blog->title }} yayın durumunu değiştir" data-blog-title="{{ $blog->title }}" data-scheduled="{{ $blog->published_at?->isFuture() ? '1' : '0' }}" @checked($blog->is_published)>
                                <label class="visually-hidden" for="publication-{{ $blog->id }}">Yayın durumu</label>
                            </div>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.blogs.publication.schedule', $blog) }}" class="d-flex flex-column gap-1">
                            @csrf @method('PATCH')
                            <input type="datetime-local" name="published_at" class="form-control form-control-sm" aria-label="{{ $blog->title }} yayın tarihi ve saati" value="{{ $blog->published_at?->format('Y-m-d\\TH:i') }}" required>
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Zamanı kaydet</button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.blogs.edit', $blog) }}" class="btn btn-outline-primary btn-sm">Düzenle</a>
                        <form method="POST" action="{{ route('admin.blogs.destroy', $blog) }}" class="d-inline" data-confirm-delete data-blog-title="{{ $blog->title }}">
                            @csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Sil</button>
                        </form>
                    </td>
                </tr>
            @empty
                            <tr><td colspan="6" class="text-center text-body-secondary py-4">Henüz blog yazısı bulunmuyor.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($blogs->hasPages())<div class="card-footer">{{ $blogs->links('pagination::bootstrap-5') }}</div>@endif
</div>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('[id^="publication-"]').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
        const switchInput = this;
        const shouldPublish = switchInput.checked;
        const title = switchInput.dataset.blogTitle;
        const isScheduled = shouldPublish && switchInput.dataset.scheduled === '1';
        switchInput.checked = !shouldPublish;

        const confirmChange = function () {
            switchInput.checked = shouldPublish;
            HTMLFormElement.prototype.submit.call(switchInput.form);
        };
        const message = isScheduled
            ? '“' + title + '” seçilen yayın saatinde görünür olacak.'
            : '“' + title + '” ' + (shouldPublish ? 'yayına alınacak.' : 'yayından kaldırılacak.');

        if (window.Swal) {
            Swal.fire({
                title: 'Yayın durumunu değiştirmek istiyor musunuz?',
                text: message,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Evet, devam et',
                cancelButtonText: 'Vazgeç',
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) confirmChange();
            });
        } else if (window.confirm(message)) {
            confirmChange();
        }
    });
});

document.querySelectorAll('[data-confirm-delete]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();

        const title = form.dataset.blogTitle;
        const submitForm = function () {
            HTMLFormElement.prototype.submit.call(form);
        };

        if (window.Swal) {
            Swal.fire({
                title: 'Blog yazısı silinsin mi?',
                text: '“' + title + '” kalıcı olarak silinecek.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Evet, sil',
                cancelButtonText: 'Vazgeç',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) submitForm();
            });
        } else if (window.confirm('“' + title + '” blog yazısını silmek istediğinize emin misiniz?')) {
            submitForm();
        }
    });
});
</script>
@endpush
@endsection
