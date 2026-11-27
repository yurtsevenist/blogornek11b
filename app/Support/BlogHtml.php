<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\UploadedFile;

class BlogHtml
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'h2', 'h3', 'h4', 'blockquote', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 's', 'a', 'img',
    ];

    public static function sanitize(string $html): string
    {
        if (strip_tags($html) === $html && ! preg_match('/<\s*\w+[^>]*>/', $html)) {
            $paragraphs = preg_split('/\r\n|\r|\n\s*\n/', trim($html)) ?: [];
            $html = implode('', array_map(
                fn ($paragraph) => '<p>'.nl2br(htmlspecialchars(trim($paragraph), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</p>',
                array_filter($paragraphs, fn ($paragraph) => trim($paragraph) !== '')
            ));
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?><div id="blog-content">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('blog-content');
        if (! $root) {
            return '';
        }

        self::cleanChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);
            if ($tag === 'img') {
                self::cleanImage($node);
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'svg', 'math'], true)) {
                    $parent->removeChild($node);
                } else {
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                }
                continue;
            }

            $href = $tag === 'a' ? $node->getAttribute('href') : null;
            while ($node->attributes->length) {
                $node->removeAttributeNode($node->attributes->item(0));
            }

            if ($tag === 'a' && $href !== null && self::safeHref($href)) {
                $node->setAttribute('href', $href);
            }

            self::cleanChildren($node);
        }
    }

    private static function cleanImage(DOMElement $image): void
    {
        $source = trim($image->getAttribute('src'));
        $alt = $image->getAttribute('alt');
        $path = str_starts_with($source, 'data:image/')
            ? self::saveAsWebp($source)
            : (preg_match('#^/storage/blog-content/[a-zA-Z0-9-]+\.webp$#', $source) ? $source : null);

        $parent = $image->parentNode;
        if (! $path || ! $parent) {
            $parent?->removeChild($image);
            return;
        }

        while ($image->attributes->length) {
            $image->removeAttributeNode($image->attributes->item(0));
        }
        $image->setAttribute('src', $path);
        if ($alt !== '') {
            $image->setAttribute('alt', substr($alt, 0, 500));
        }
        $image->setAttribute('loading', 'lazy');
    }

    private static function saveAsWebp(string $dataUri): ?string
    {
        if (! preg_match('#^data:image/(png|jpeg|jpg|gif|webp);base64,([a-zA-Z0-9+/=\r\n]+)$#', $dataUri, $matches)) {
            throw ValidationException::withMessages(['content' => 'İçerikteki görsellerden biri geçerli bir görsel değil.']);
        }

        $binary = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);
        if ($binary === false || strlen($binary) > 8 * 1024 * 1024) {
            throw ValidationException::withMessages(['content' => 'Görseller 8 MB boyutunu aşamaz.']);
        }

        return self::saveBinaryAsWebp($binary);
    }

    public static function saveUploadedImage(UploadedFile $upload, string $directory = 'blog-content'): string
    {
        if (! in_array($directory, ['blog-content', 'blog-covers'], true)) {
            throw new \InvalidArgumentException('Unsupported blog image directory.');
        }

        $path = self::saveBinaryAsWebp($upload->get(), $directory);

        if (! $path) {
            throw ValidationException::withMessages(['image' => 'Görsel WebP biçimine dönüştürülemedi.']);
        }

        return $path;
    }

    private static function saveBinaryAsWebp(string $binary, string $directory = 'blog-content'): ?string
    {
        if (strlen($binary) > 8 * 1024 * 1024) {
            throw ValidationException::withMessages(['content' => 'Görseller 8 MB boyutunu aşamaz.']);
        }

        $imageInfo = @getimagesizefromstring($binary);
        if (! $imageInfo || ! in_array($imageInfo['mime'], ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)
            || $imageInfo[0] * $imageInfo[1] > 20000000) {
            throw ValidationException::withMessages(['content' => 'Görsel biçimi desteklenmiyor veya görsel boyutu çok büyük.']);
        }

        $image = @imagecreatefromstring($binary);
        if (! $image) {
            throw ValidationException::withMessages(['content' => 'İçerikteki görsel dönüştürülemedi.']);
        }

        ob_start();
        $converted = imagewebp($image, null, 82);
        $webp = ob_get_clean();
        imagedestroy($image);

        if (! $converted || ! $webp) {
            throw ValidationException::withMessages(['content' => 'Görsel WebP biçimine dönüştürülemedi.']);
        }

        $disk = Storage::disk('public');
        $disk->makeDirectory($directory);
        $relativePath = $directory.'/'.Str::uuid().'.webp';
        if (! $disk->put($relativePath, $webp)) {
            throw ValidationException::withMessages(['content' => 'Dönüştürülen görsel kaydedilemedi.']);
        }

        return '/storage/'.$relativePath;
    }

    private static function safeHref(string $href): bool
    {
        $scheme = parse_url(trim($href), PHP_URL_SCHEME);

        return $scheme === null || in_array(strtolower($scheme), ['http', 'https', 'mailto'], true);
    }
}
