<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Support\BlogHtml;
use App\Support\BlogPageCache;
use App\Notifications\SiteNotification;
use App\Support\SiteNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Carbon\Carbon;

class BlogController extends Controller
{
    public function index()
    {
        $this->authorizeEditor();

        $blogs = Blog::with(['user', 'categories'])->latest()->paginate(15);

        return view('admin.blogs.index', compact('blogs'));
    }

    public function create()
    {
        $this->authorizeEditor();

        return view('admin.blogs.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $this->authorizeEditor();
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:1900'],
            'type' => ['nullable', 'in:content,cover'],
        ]);

        return response()->json([
            'url' => BlogHtml::saveUploadedImage(
                $data['image'],
                ($data['type'] ?? 'content') === 'cover' ? 'blog-covers' : 'blog-content'
            ),
        ]);
    }

    public function store(Request $request, SiteNotificationService $notifications)
    {
        $this->authorizeEditor();
        $data = $this->validatedData($request);
        $categoryIds = $this->resolveCategoryIds($data['categories'] ?? []);
        unset($data['categories']);
        $data['content'] = BlogHtml::sanitize($data['content']);
        $data['user_id'] = $request->user()->id;
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['tags'] = $this->parseTags($data['tags'] ?? null);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'], config('app.timezone'))
            : ($data['is_published'] ? now() : null);

        $blog = Blog::create($data);
        $blog->categories()->sync($categoryIds);
        if ($this->isPublic($blog)) {
            $this->notifyPublishedBlog($blog, $notifications);
        }

        return redirect()->route('admin.blogs.index')->with('success', 'Blog yazısı eklendi.');
    }

    public function edit(Blog $blog)
    {
        $this->authorizeEditor();

        $blog->load('categories');

        return view('admin.blogs.edit', [
            'blog' => $blog,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Blog $blog, SiteNotificationService $notifications)
    {
        $this->authorizeEditor();
        $oldSlug = $blog->slug;
        $wasPublic = $this->isPublic($blog);
        $data = $this->validatedData($request);
        $categoryIds = $this->resolveCategoryIds($data['categories'] ?? []);
        unset($data['categories']);
        $data['content'] = BlogHtml::sanitize($data['content']);
        $data['slug'] = $this->uniqueSlug($data['title'], $blog->id);
        $data['tags'] = $this->parseTags($data['tags'] ?? null);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'], config('app.timezone'))
            : ($data['is_published'] ? ($blog->published_at ?? now()) : null);

        $blog->update($data);
        $blog->categories()->sync($categoryIds);
        if (! $wasPublic && $this->isPublic($blog)) {
            $this->notifyPublishedBlog($blog, $notifications);
        }
        BlogPageCache::forgetSlug($oldSlug);
        BlogPageCache::forgetSlug($blog->slug);

        return redirect()->route('admin.blogs.index')->with('success', 'Blog yazısı güncellendi.');
    }

    public function togglePublication(Blog $blog, SiteNotificationService $notifications)
    {
        $this->authorizeEditor();
        $slug = $blog->slug;
        $wasPublic = $this->isPublic($blog);

        if ($blog->is_published) {
            $blog->is_published = false;
            $message = 'Blog yazısı yayından kaldırıldı.';
        } else {
            $blog->is_published = true;
            if (! $blog->published_at || $blog->published_at->isPast()) {
                $blog->published_at = now();
            }
            $message = $blog->published_at->isFuture()
                ? 'Blog yazısının planlanan yayını etkinleştirildi.'
                : 'Blog yazısı yayına alındı.';
        }

        $blog->save();
        if (! $wasPublic && $this->isPublic($blog)) {
            $this->notifyPublishedBlog($blog, $notifications);
        }
        BlogPageCache::forgetSlug($slug);

        return redirect()->route('admin.blogs.index')->with('success', $message);
    }

    public function schedulePublication(Request $request, Blog $blog, SiteNotificationService $notifications)
    {
        $this->authorizeEditor();
        $slug = $blog->slug;
        $wasPublic = $this->isPublic($blog);
        $data = $request->validate([
            'published_at' => ['required', 'date'],
        ]);

        $blog->published_at = Carbon::parse($data['published_at'], config('app.timezone'));
        $blog->is_published = true;
        $blog->save();
        if (! $wasPublic && $this->isPublic($blog)) {
            $this->notifyPublishedBlog($blog, $notifications);
        }
        BlogPageCache::forgetSlug($slug);

        $message = $blog->published_at->isFuture()
            ? 'Blog yazısı yayınlanmak üzere planlandı.'
            : 'Blog yazısı yayına alındı.';

        return redirect()->route('admin.blogs.index')->with('success', $message);
    }

    public function destroy(Blog $blog)
    {
        $this->authorizeEditor();
        $slug = $blog->slug;
        $blog->delete();
        BlogPageCache::forgetSlug($slug);

        return redirect()->route('admin.blogs.index')->with('success', 'Blog yazısı silindi.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'published_at' => ['nullable', 'date'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['required', 'string', 'max:260', 'distinct'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'cover_image' => ['nullable', 'string', 'max:255'],
        ], [
            'title.required' => 'Başlık alanı zorunludur.',
            'content.required' => 'İçerik alanı zorunludur.',
        ]);
    }

    private function resolveCategoryIds(array $selectedValues): array
    {
        $ids = [];

        foreach (array_unique($selectedValues) as $value) {
            $value = (string) $value;

            if (str_starts_with($value, 'new:')) {
                $name = trim(substr($value, 4));
                if ($name === '' || Str::length($name) > 255) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'categories' => 'Yeni kategori adı 1 ile 255 karakter arasında olmalıdır.',
                    ]);
                }

                $category = Category::where('name', $name)->first();
                if (! $category) {
                    $baseSlug = Str::slug($name) ?: 'kategori';
                    $slug = $baseSlug;
                    $suffix = 2;
                    while (Category::where('slug', $slug)->exists()) {
                        $slug = $baseSlug.'-'.$suffix++;
                    }

                    $category = Category::create(['name' => $name, 'slug' => $slug]);
                }
                $ids[] = $category->id;
                continue;
            }

            if (! ctype_digit($value) || ! ($categoryId = Category::whereKey($value)->value('id'))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'categories' => 'Seçilen kategorilerden biri geçersiz.',
                ]);
            }
            $ids[] = $categoryId;
        }

        return array_values(array_unique($ids));
    }

    private function parseTags(?string $tags): ?array
    {
        $tags = collect(explode(',', $tags ?? ''))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->unique()
            ->values();

        return $tags->isEmpty() ? null : $tags->all();
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'blog-yazisi';
        $slug = $base;
        $suffix = 2;

        while (Blog::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    private function authorizeEditor(): void
    {
        abort_unless(in_array(auth()->user()->role, ['yönetici', 'editör'], true), 403);
    }

    private function isPublic(Blog $blog): bool
    {
        return $blog->is_published && (! $blog->published_at || $blog->published_at->isPast());
    }

    private function notifyPublishedBlog(Blog $blog, SiteNotificationService $notifications): void
    {
        $notifications->sendToAudience(new SiteNotification(
            'Yeni blog yazısı',
            $blog->title.' yayınlandı.',
            'blog',
            route('blogs.show', ['slug' => $blog->slug], false),
            'bi-journal-text'
        ));
    }
}
