@extends('layouts.admin.master')

@section('title', 'Site ayarları')
@section('page-title', 'Site ayarları')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/dropzone@5.9.3/dist/min/dropzone.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-lite.min.css">
<style>
    .site-logo-dropzone { min-height: 125px; border: 2px dashed #adb5bd; border-radius: .5rem; background: #f8f9fa; }
    .site-logo-dropzone .dz-message { margin: 2rem 0; color: #495057; }
    .logo-crop-image { display: block; max-width: 100%; max-height: 420px; }
    .logo-crop-preview { display: block; max-width: 220px; max-height: 90px; object-fit: contain; }
    .note-editor.note-frame { border-color: #ced4da; }
</style>
@endpush

@section('content')
<form action="{{ route('admin.site-settings.update') }}" method="post" enctype="multipart/form-data">
    @csrf @method('put')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><strong>Formda hatalar var.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="card"><div class="card-header"><h3 class="card-title">Marka ve genel bilgiler</h3></div><div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label" for="site_name">Site adı</label><input class="form-control" id="site_name" name="site_name" required maxlength="255" value="{{ old('site_name', $settings->site_name) }}"></div>
        <div class="col-md-6"><label class="form-label" for="tagline">Kısa tanıtım / slogan</label><input class="form-control" id="tagline" name="tagline" maxlength="255" value="{{ old('tagline', $settings->tagline) }}"></div>
        <div class="col-md-6">
            <label class="form-label" for="site-logo-dropzone">Logo (JPG, PNG, GIF veya WebP; en fazla 2 MB)</label>
            <div id="site-logo-dropzone" class="dropzone site-logo-dropzone" aria-label="Logo görselini bırakın veya seçmek için tıklayın"><div class="dz-message">Logoyu buraya bırakın veya dosya seçmek için tıklayın</div></div>
            <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
            <div id="logo-crop-panel" class="mt-3" hidden>
                <p class="form-text">Kırpma alanını sürükleyerek seçin; yakınlaştırmak için tekerleği kullanabilirsiniz.</p>
                <img id="logo-crop-image" class="logo-crop-image" alt="Kırpılacak logo önizlemesi">
                <div class="d-flex gap-2 mt-2"><button type="button" id="crop-logo-button" class="btn btn-outline-primary btn-sm">Kırp ve kullan</button><button type="button" id="clear-logo-button" class="btn btn-outline-secondary btn-sm">Seçimi temizle</button></div>
            </div>
            <div id="cropped-logo-preview" class="mt-3" @if(!$settings->logo_path) hidden @endif>
                <div class="small text-body-secondary mb-1">{{ $settings->logo_path ? 'Mevcut logo' : 'Kırpılmış logo önizlemesi' }}</div>
                <img class="logo-crop-preview" src="{{ $settings->logo_path ? Storage::disk('public')->url($settings->logo_path) : '' }}" alt="Logo önizlemesi">
            </div>
        </div>
        <div class="col-12"><label class="form-label" for="site_description">Site açıklaması</label><textarea class="form-control" id="site_description" name="site_description" rows="2" maxlength="1000">{{ old('site_description', $settings->site_description) }}</textarea></div>
    </div></div>
    <div class="card"><div class="card-header"><h3 class="card-title">SEO ve coğrafi bilgiler</h3></div><div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label" for="meta_title">Varsayılan meta başlığı</label><input class="form-control" id="meta_title" name="meta_title" maxlength="255" value="{{ old('meta_title', $settings->meta_title) }}"></div>
        <div class="col-md-6"><label class="form-label" for="meta_keywords">Meta anahtar kelimeleri</label><input class="form-control" id="meta_keywords" name="meta_keywords" maxlength="500" value="{{ old('meta_keywords', $settings->meta_keywords) }}"></div>
        <div class="col-12"><label class="form-label" for="meta_description">Varsayılan meta açıklaması</label><textarea class="form-control" id="meta_description" name="meta_description" rows="2" maxlength="500">{{ old('meta_description', $settings->meta_description) }}</textarea></div>
        <div class="col-md-6"><label class="form-label" for="og_image">Sosyal paylaşım görseli (JPG, PNG veya WebP; en fazla 4 MB)</label><input class="form-control" type="file" id="og_image" name="og_image" accept="image/jpeg,image/png,image/webp">@if($settings->og_image_path)<img class="mt-2" src="{{ Storage::disk('public')->url($settings->og_image_path) }}" alt="Mevcut paylaşım görseli" style="max-height:100px">@endif</div>
        <div class="col-md-6"><label class="form-label" for="geo_country">Ülke kodu (ISO 3166-1 alpha-2)</label><input class="form-control" id="geo_country" name="geo_country" maxlength="2" value="{{ old('geo_country', $settings->geo_country) }}"></div>
        <div class="col-md-4"><label class="form-label" for="geo_region">Bölge / il kodu</label><input class="form-control" id="geo_region" name="geo_region" value="{{ old('geo_region', $settings->geo_region) }}"></div>
        <div class="col-md-4"><label class="form-label" for="geo_locality">Şehir / ilçe</label><input class="form-control" id="geo_locality" name="geo_locality" value="{{ old('geo_locality', $settings->geo_locality) }}"></div>
        <div class="col-md-2"><label class="form-label" for="geo_latitude">Enlem</label><input class="form-control" type="number" step="any" min="-90" max="90" id="geo_latitude" name="geo_latitude" value="{{ old('geo_latitude', $settings->geo_latitude) }}"></div>
        <div class="col-md-2"><label class="form-label" for="geo_longitude">Boylam</label><input class="form-control" type="number" step="any" min="-180" max="180" id="geo_longitude" name="geo_longitude" value="{{ old('geo_longitude', $settings->geo_longitude) }}"></div>
    </div></div>
    <div class="card"><div class="card-header"><h3 class="card-title">Hakkımda sayfası</h3></div><div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label" for="about_eyebrow">Üst etiket</label><input class="form-control" id="about_eyebrow" name="about_eyebrow" value="{{ old('about_eyebrow', $settings->about_eyebrow) }}"></div>
        <div class="col-md-6"><label class="form-label" for="about_title">Sayfa başlığı</label><input class="form-control" id="about_title" name="about_title" value="{{ old('about_title', $settings->about_title) }}"></div>
        <div class="col-12"><label class="form-label" for="about_intro">Kısa giriş</label><textarea class="form-control" id="about_intro" name="about_intro" rows="2" maxlength="1000">{{ old('about_intro', $settings->about_intro) }}</textarea></div>
        <div class="col-12"><label class="form-label" for="about_story_title">Hikâye başlığı</label><input class="form-control" id="about_story_title" name="about_story_title" value="{{ old('about_story_title', $settings->about_story_title) }}"></div>
        <div class="col-12"><label class="form-label" for="about_content">Hikâye içeriği</label><textarea class="form-control" id="about_content" name="about_content" rows="10" maxlength="30000">{{ old('about_content', $settings->about_content) }}</textarea><div class="form-text">Biçimlendirilmiş metniniz kaydedilmeden önce güvenli HTML olarak temizlenir.</div></div>
    </div></div>
    <div class="mb-4"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Ayarları kaydet</button></div>
</form>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/dropzone@5.9.3/dist/min/dropzone.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/lang/summernote-tr-TR.min.js"></script>
<script>
Dropzone.autoDiscover = false;
document.addEventListener('DOMContentLoaded', function () {
    $('#about_content').summernote({
        height: 320,
        lang: 'tr-TR',
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['link']],
            ['view', ['codeview', 'help']]
        ],
        styleTags: ['p', 'h2', 'h3', 'h4', 'blockquote'],
        callbacks: {
            onImageUpload: function () {
                window.alert('Hakkımda metnine görsel eklenemiyor.');
            }
        }
    });

    const form = document.querySelector('form[action="{{ route('admin.site-settings.update') }}"]');
    const fileInput = document.getElementById('logo');
    const cropPanel = document.getElementById('logo-crop-panel');
    const cropImage = document.getElementById('logo-crop-image');
    const cropButton = document.getElementById('crop-logo-button');
    const clearButton = document.getElementById('clear-logo-button');
    const preview = document.querySelector('#cropped-logo-preview img');
    const previewWrap = document.getElementById('cropped-logo-preview');
    let cropper = null;
    let sourceUrl = null;
    let logoIsCropped = true;

    const dropzone = new Dropzone('#site-logo-dropzone', {
        url: window.location.pathname,
        autoProcessQueue: false,
        maxFilesize: 2,
        acceptedFiles: 'image/jpeg,image/png,image/gif,image/webp',
        addRemoveLinks: false,
        dictInvalidFileType: 'JPG, PNG, GIF veya WebP biçiminde bir görsel seçin.',
        dictFileTooBig: 'Logo dosyası en fazla 2 MB olabilir.',
        dictMaxFilesExceeded: 'Tek seferde bir logo seçebilirsiniz.',
        dictFallbackMessage: 'Dosya bırakma desteklenmiyor; alana tıklayarak görsel seçebilirsiniz.',
        init: function () {
            this.on('addedfile', function (file) {
                this.files.slice(0, -1).forEach((previousFile) => this.removeFile(previousFile));
                if (cropper) cropper.destroy();
                if (sourceUrl) URL.revokeObjectURL(sourceUrl);
                sourceUrl = URL.createObjectURL(file);
                cropImage.src = sourceUrl;
                cropPanel.hidden = false;
                logoIsCropped = false;
                cropButton.disabled = true;
                cropImage.onload = function () {
                    cropper = new Cropper(cropImage, {
                        aspectRatio: 3,
                        viewMode: 1,
                        autoCropArea: 0.9,
                        responsive: true,
                        background: false
                    });
                    cropButton.disabled = false;
                };
            });
            this.on('error', function (file, message) {
                window.alert(typeof message === 'string' ? message : 'Logo dosyası yüklenemedi.');
                this.removeFile(file);
            });
        }
    });

    cropButton.addEventListener('click', function () {
        if (!cropper) return;
        cropButton.disabled = true;
        cropper.getCroppedCanvas({ width: 1200, height: 400, imageSmoothingQuality: 'high' }).toBlob(function (blob) {
            if (!blob) {
                cropButton.disabled = false;
                window.alert('Logo kırpılamadı. Başka bir görsel deneyin.');
                return;
            }
            const croppedFile = new File([blob], 'logo.webp', { type: 'image/webp' });
            const transfer = new DataTransfer();
            transfer.items.add(croppedFile);
            fileInput.files = transfer.files;
            preview.src = URL.createObjectURL(blob);
            previewWrap.hidden = false;
            previewWrap.querySelector('div').textContent = 'Kırpılmış logo önizlemesi';
            cropPanel.hidden = true;
            logoIsCropped = true;
            cropButton.disabled = false;
        }, 'image/webp', 0.9);
    });

    clearButton.addEventListener('click', function () {
        dropzone.removeAllFiles(true);
        fileInput.value = '';
        cropPanel.hidden = true;
        previewWrap.hidden = {{ $settings->logo_path ? 'false' : 'true' }};
        if (cropper) cropper.destroy();
        cropper = null;
        if (sourceUrl) URL.revokeObjectURL(sourceUrl);
        sourceUrl = null;
        preview.src = '{{ $settings->logo_path ? Storage::disk('public')->url($settings->logo_path) : '' }}';
        logoIsCropped = true;
    });

    form.addEventListener('submit', function (event) {
        const aboutHtml = $('#about_content').summernote('code');
        if (aboutHtml.length > 30000) {
            event.preventDefault();
            window.alert('Hakkımda içeriği 30.000 karakteri aşamaz.');
            return;
        }
        if (!logoIsCropped) {
            event.preventDefault();
            window.alert('Devam etmeden önce logoyu kırpıp kullanın veya seçimi temizleyin.');
            cropButton.focus();
        }
    });

});
</script>
@endpush

