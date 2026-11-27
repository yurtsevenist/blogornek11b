@if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="mb-3"><label for="title" class="form-label">Başlık</label><input id="title" name="title" class="form-control" required maxlength="255" value="{{ old('title', $blog->title ?? '') }}"></div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Kategoriler</label>
        <div class="form-text mb-2">Bir blog yazısı için birden fazla kategori seçebilirsiniz.</div>
        @php($selectedCategories = old('categories', isset($blog) ? $blog->categories->pluck('id')->all() : []))
        <select id="categories" name="categories[]" class="form-select" multiple data-placeholder="Kategori seçin">
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(in_array($category->id, $selectedCategories))>{{ $category->name }}</option>
            @endforeach
            @foreach ($selectedCategories as $selectedCategory)
                @if (str_starts_with((string) $selectedCategory, 'new:'))
                    <option value="{{ $selectedCategory }}" selected>{{ substr($selectedCategory, 4) }}</option>
                @endif
            @endforeach
        </select>
        <div class="form-text mt-2">Yeni kategori oluşturmak için adını yazıp Enter’a basın. Birden fazla kategori seçebilirsiniz.</div>
    </div>
    <div class="col-md-6 mb-3"><label for="tags" class="form-label">Etiketler</label><input id="tags" name="tags" class="form-control" value="{{ old('tags', isset($blog) ? implode(', ', $blog->tags ?? []) : '') }}"><div class="form-text">Etiketleri virgülle ayırın.</div></div>
</div>
<div class="mb-3">
    <label for="cover_upload" class="form-label">Kapak görseli</label>
    <input id="cover_image" name="cover_image" type="hidden" value="{{ old('cover_image', $blog->cover_image ?? '') }}">
    <input id="cover_upload" type="file" class="d-none" accept="image/jpeg,image/png,image/gif,image/webp">
    <div id="cover-dropzone" class="border border-2 border-secondary-subtle rounded text-center p-4" role="button" tabindex="0" aria-label="Kapak görseli seçin veya buraya sürükleyin">
        <i class="bi bi-cloud-arrow-up fs-1 text-primary"></i>
        <p class="mb-1 fw-semibold">Görseli buraya sürükleyip bırakın</p>
        <p class="text-body-secondary small mb-3">veya cihazınızdan bir dosya seçin</p>
        <button id="cover-browse" type="button" class="btn btn-outline-primary btn-sm">Görsel seç</button>
    </div>
    <div class="form-text">JPG, PNG, GIF veya WebP; en fazla 1,9 MB. Yüklenince WebP olarak kaydedilir.</div>
    <div id="cover-upload-status" class="small mt-2" aria-live="polite"></div>
    <div id="cover-preview-wrap" class="mt-3 {{ old('cover_image', $blog->cover_image ?? '') ? '' : 'd-none' }}">
        <img id="cover-preview" src="{{ old('cover_image', $blog->cover_image ?? '') }}" alt="Kapak görseli önizlemesi" style="max-width: 320px; max-height: 220px; object-fit: contain;">
        <button id="cover-remove" type="button" class="btn btn-outline-danger btn-sm ms-2">Kapağı kaldır</button>
    </div>
</div>
<div class="modal fade" id="cover-crop-modal" tabindex="-1" aria-labelledby="cover-crop-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="cover-crop-title">Kapak görselini kırp</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body"><div class="cover-crop-container"><img id="cover-crop-image" alt="Kırpılacak kapak görseli"></div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <button type="button" id="cover-crop-save" class="btn btn-primary"><i class="bi bi-crop me-1"></i>Kırp ve yükle</button>
            </div>
        </div>
    </div>
</div>
<div class="mb-3"><label for="excerpt" class="form-label">Kısa açıklama</label><textarea id="excerpt" name="excerpt" class="form-control" rows="3">{{ old('excerpt', $blog->excerpt ?? '') }}</textarea></div>
<div class="card card-body bg-body-tertiary mb-3">
    <h3 class="h6">Arama motoru ve paylaşım bilgileri</h3>
    <div class="mb-3"><label for="meta_title" class="form-label">SEO başlığı</label><input id="meta_title" name="meta_title" class="form-control" maxlength="255" value="{{ old('meta_title', $blog->meta_title ?? '') }}" placeholder="Boş bırakılırsa blog başlığı kullanılır"><div class="form-text">Arama sonuçlarında kullanılacak başlık.</div></div>
    <div><label for="meta_description" class="form-label">SEO açıklaması</label><textarea id="meta_description" name="meta_description" class="form-control" rows="2" maxlength="500" placeholder="Boş bırakılırsa kısa açıklama veya içerikten oluşturulur">{{ old('meta_description', $blog->meta_description ?? '') }}</textarea><div class="form-text">Yazıyı doğru ve öz biçimde tanımlayan bir açıklama yazın.</div></div>
</div>
<div class="mb-3"><label for="content" class="form-label">İçerik</label><textarea id="content" name="content" class="form-control" rows="12">{{ old('content', $blog->content ?? '') }}</textarea><div class="form-text">H2/H3 başlıkları ve kısa paragraflar kullanın; yazının ana yanıtını başta verin ve yararlandığınız özgün kaynaklara bağlantı ekleyin.</div></div>
<div class="mb-3">
    <label for="published_at" class="form-label">Yayın tarihi ve saati</label>
    <input id="published_at" name="published_at" type="datetime-local" class="form-control" value="{{ old('published_at', isset($blog) && $blog->published_at ? $blog->published_at->format('Y-m-d\\TH:i') : '') }}">
    <div class="form-text">Saat dilimi: {{ config('app.timezone') }}. Yayın anahtarı açık ve saat gelecekteyse yazı bu saate kadar gizli kalır.</div>
</div>
<div class="form-check form-switch mb-4">
    <input id="is_published" name="is_published" type="checkbox" value="1" class="form-check-input" role="switch" @checked(old('is_published', $blog->is_published ?? false))>
    <label for="is_published" class="form-check-label">Yayında / planlandı</label>
</div>

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<style>
#cover-dropzone { cursor: pointer; transition: background-color .15s ease, border-color .15s ease; }
#cover-dropzone:hover, #cover-dropzone.is-dragging { background: rgba(var(--bs-primary-rgb), .08); border-color: var(--bs-primary) !important; }
.cover-crop-container { height: min(65vh, 600px); background: #212529; }
.cover-crop-container img { display: block; max-width: 100%; max-height: 100%; }
.select2-container--bootstrap-5 .select2-selection { min-height: calc(2.25rem + 2px); }
</style>
@endpush
@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/i18n/tr.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/lang/summernote-tr-TR.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const editor = $('#content');
    $('#categories').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Kategori seçin',
        closeOnSelect: false,
        language: 'tr',
        tags: true,
        tokenSeparators: [','],
        createTag: function (params) {
            const term = $.trim(params.term);
            if (!term) return null;
            return { id: 'new:' + term, text: term, newTag: true };
        }
    });
    const coverUpload = document.getElementById('cover_upload');
    const coverPath = document.getElementById('cover_image');
    const coverStatus = document.getElementById('cover-upload-status');
    const coverPreviewWrap = document.getElementById('cover-preview-wrap');
    const coverPreview = document.getElementById('cover-preview');
    const coverDropzone = document.getElementById('cover-dropzone');
    const cropModalElement = document.getElementById('cover-crop-modal');
    const cropModal = new bootstrap.Modal(cropModalElement);
    const cropImage = document.getElementById('cover-crop-image');
    let cropper = null;
    let cropImageUrl = null;

    document.getElementById('cover-browse').addEventListener('click', function (event) {
        event.stopPropagation();
        coverUpload.click();
    });
    coverDropzone.addEventListener('click', function () { coverUpload.click(); });
    coverDropzone.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            coverUpload.click();
        }
    });
    ['dragenter', 'dragover'].forEach(function (eventName) {
        coverDropzone.addEventListener(eventName, function (event) {
            event.preventDefault();
            coverDropzone.classList.add('is-dragging');
        });
    });
    ['dragleave', 'dragend'].forEach(function (eventName) {
        coverDropzone.addEventListener(eventName, function (event) {
            event.preventDefault();
            coverDropzone.classList.remove('is-dragging');
        });
    });
    coverDropzone.addEventListener('drop', function (event) {
        event.preventDefault();
        coverDropzone.classList.remove('is-dragging');
        const file = event.dataTransfer.files[0];
        if (!file) return;
        const transfer = new DataTransfer();
        transfer.items.add(file);
        coverUpload.files = transfer.files;
        coverUpload.dispatchEvent(new Event('change', { bubbles: true }));
    });

    coverUpload.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            coverStatus.textContent = 'Lütfen geçerli bir görsel dosyası seçin.';
            coverStatus.className = 'small mt-2 text-danger';
            coverUpload.value = '';
            return;
        }

        if (cropImageUrl) URL.revokeObjectURL(cropImageUrl);
        cropImageUrl = URL.createObjectURL(file);
        cropImage.src = cropImageUrl;
        cropModal.show();
    });

    cropModalElement.addEventListener('shown.bs.modal', function () {
        if (cropper) cropper.destroy();
        cropper = new Cropper(cropImage, {
            aspectRatio: 16 / 9,
            viewMode: 1,
            autoCropArea: 1,
            responsive: true,
            background: false,
            checkOrientation: true
        });
    });

    cropModalElement.addEventListener('hidden.bs.modal', function () {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        if (cropImageUrl) {
            URL.revokeObjectURL(cropImageUrl);
            cropImageUrl = null;
        }
        cropImage.removeAttribute('src');
        coverUpload.value = '';
    });

    document.getElementById('cover-crop-save').addEventListener('click', function () {
        if (!cropper) return;

        const button = this;
        button.disabled = true;
        cropper.getCroppedCanvas({
            width: 1600,
            height: 900,
            imageSmoothingEnabled: true,
            imageSmoothingQuality: 'high'
        }).toBlob(function (blob) {
            button.disabled = false;
            if (!blob) {
                coverStatus.textContent = 'Görsel kırpılamadı. Lütfen başka bir görsel deneyin.';
                coverStatus.className = 'small mt-2 text-danger';
                return;
            }

            if (blob.size > 1900 * 1024) {
                coverStatus.textContent = 'Kırpılan görsel 1,9 MB sınırını aşıyor. Daha küçük bir alan seçin.';
                coverStatus.className = 'small mt-2 text-danger';
                return;
            }

            const croppedFile = new File([blob], 'cover.jpg', { type: 'image/jpeg' });
            cropModal.hide();
            uploadCover(croppedFile);
        }, 'image/jpeg', 0.86);
    });

    function uploadCover(file) {

        const formData = new FormData();
        formData.append('image', file);
        formData.append('type', 'cover');
        formData.append('_token', editor.closest('form').find('input[name="_token"]').val());
        coverStatus.textContent = 'Kapak görseli yükleniyor…';
        coverStatus.className = 'small mt-2 text-body-secondary';

        $.ajax({
            url: '{{ route('admin.blogs.images.store') }}',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                coverPath.value = response.url;
                coverPreview.src = response.url;
                coverPreviewWrap.classList.remove('d-none');
                coverStatus.textContent = 'Kapak görseli yüklendi.';
                coverStatus.className = 'small mt-2 text-success';
            },
            error: function (xhr) {
                coverStatus.textContent = xhr.responseJSON?.errors?.image?.[0]
                    || 'Görsel yüklenemedi. Görselin 1,9 MB altında olduğundan emin olun.';
                coverStatus.className = 'small mt-2 text-danger';
                coverUpload.value = '';
            }
        });
    }

    document.getElementById('cover-remove').addEventListener('click', function () {
        coverPath.value = '';
        coverUpload.value = '';
        coverPreviewWrap.classList.add('d-none');
        coverPreview.removeAttribute('src');
        coverStatus.textContent = 'Kapak görseli kaldırılacak.';
        coverStatus.className = 'small mt-2 text-body-secondary';
    });

    editor.summernote({
        height: 360,
        lang: 'tr-TR',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['fontsize', ['fontsize']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link', 'picture']],
            ['view', ['fullscreen', 'codeview']]
        ],
        styleTags: ['p', 'h2', 'h3', 'h4', 'blockquote'],
        dialogsInBody: true,
        callbacks: {
            onImageUpload: function (files) {
                const formData = new FormData();
                formData.append('image', files[0]);
                formData.append('type', 'content');
                formData.append('_token', editor.closest('form').find('input[name="_token"]').val());

                $.ajax({
                    url: '{{ route('admin.blogs.images.store') }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (response) {
                        editor.summernote('insertImage', response.url);
                    },
                    error: function (xhr) {
                        const message = xhr.responseJSON?.errors?.image?.[0]
                            || xhr.responseJSON?.errors?.content?.[0]
                            || 'Görsel yüklenemedi. Görselin 1,9 MB altında olduğundan emin olun.';
                        alert(message);
                    }
                });
            }
        }
    });

    editor.closest('form').on('submit', function (event) {
        const html = editor.summernote('code');
        const text = $('<div>').html(html).text().trim();

        if (!text) {
            event.preventDefault();
            alert('Blog içeriği boş bırakılamaz.');
            editor.summernote('focus');
        }
    });
});
</script>
@endpush
