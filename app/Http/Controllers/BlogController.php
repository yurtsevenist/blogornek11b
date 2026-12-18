<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\SiteSetting;
use App\Models\BlogComment;
use App\Support\BlogHtml;
use App\Support\BlogPageCache;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index()
    {
        $blogs = Blog::with('categories')->visibleToPublic()->latest()->take(6)->get();

        return view('anasayfa', compact('blogs'));
    }

    public function list(Request $request)
    {
        $query = Blog::with('categories')->visibleToPublic()->latest();

        if ($request->filled('kategori')) {
            $category = $request->query('kategori');
            $query->whereHas('categories', function ($categories) use ($category) {
                $categories->where('slug', $category)->orWhere('name', $category);
            });
        }

        if ($request->filled('etiket')) {
            $query->whereJsonContains('tags', $request->query('etiket'));
        }

        $blogs = $query->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'html' => view('blogs._list-items', compact('blogs'))->render(),
                'next_page_url' => $blogs->nextPageUrl(),
            ]);
        }

        return view('blogyazilari', array_merge(
            ['blogs' => $blogs],
            $this->sidebarData()
        ));
    }

    public function show(string $slug)
    {
        $blog = BlogPageCache::findPublished($slug);
        abort_unless($blog, 404);

        $blog->views_count = BlogPageCache::changeCounter($blog->id, 'views_count');
        $commentCount = BlogComment::visible()->where('blog_id', $blog->id)->count();
        $comments = BlogComment::visible()
            ->where('blog_id', $blog->id)
            ->whereNull('parent_id')
            ->withCount(['likes', 'dislikes', 'replies'])
            ->with(['user', 'reactions'])
            ->latest()
            ->paginate(15);
        $commentsNextUrl = $comments->hasMorePages()
            ? route('blogs.comments.index', ['slug' => $blog->slug, 'page' => 2])
            : null;
        $canonical = route('blogs.show', $blog->slug);
        $description = $blog->meta_description
            ?: ($blog->excerpt ?: Str::limit(preg_replace('/\s+/', ' ', strip_tags($blog->content)), 160));
        $image = $blog->cover_image
            ? (filter_var($blog->cover_image, FILTER_VALIDATE_URL) ? $blog->cover_image : url($blog->cover_image))
            : null;
        $publishedAt = ($blog->published_at ?? $blog->created_at)->toAtomString();
        $articleSchema = [
            '@type' => 'BlogPosting',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
            'headline' => $blog->title,
            'description' => $description,
            'datePublished' => $publishedAt,
            'dateModified' => $blog->updated_at->toAtomString(),
            'author' => $blog->user
                ? ['@type' => 'Person', 'name' => $blog->user->name]
                : ['@type' => 'Organization', 'name' => SiteSetting::current()->site_name],
            'publisher' => ['@type' => 'Organization', 'name' => SiteSetting::current()->site_name],
            'inLanguage' => 'tr-TR',
            'isAccessibleForFree' => true,
            'articleSection' => $blog->categories->pluck('name')->values()->all(),
            'keywords' => array_values(array_unique(array_merge(
                $blog->tags ?? [],
                $blog->categories->pluck('name')->all()
            ))),
        ];
        if ($image) {
            $articleSchema['image'] = [$image];
        }

        $seo = [
            'title' => $blog->meta_title ?: $blog->title,
            'description' => $description,
            'canonical' => $canonical,
            'image' => $image,
            'published_at' => $publishedAt,
            'modified_at' => $blog->updated_at->toAtomString(),
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $articleSchema,
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Anasayfa', 'item' => url('/')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog yazıları', 'item' => route('blogs.index')],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => $blog->title, 'item' => $canonical],
                        ],
                    ],
                ],
            ],
        ];

        return view('blogdetay', array_merge(
            [
                'blog' => $blog,
                'comments' => $comments,
                'commentCount' => $commentCount,
                'commentsNextUrl' => $commentsNextUrl,
                'seo' => $seo,
                'currentReaction' => request()->session()->get('blog_reactions.'.$blog->id),
            ],
            $this->sidebarData()
        ));
    }

    public function react(Request $request, string $slug)
    {
        $data = $request->validate(['reaction' => ['required', 'in:like,dislike']]);
        $blog = BlogPageCache::findPublished($slug);
        abort_unless($blog, 404);

        $next = $data['reaction'];
        $previous = $request->session()->get('blog_reactions.'.$blog->id);
        $counter = $next === 'like' ? 'likes_count' : 'dislikes_count';

        if ($previous !== $next) {
            if (in_array($previous, ['like', 'dislike'], true)) {
                BlogPageCache::changeCounter($blog->id, $previous === 'like' ? 'likes_count' : 'dislikes_count', -1);
            }
            BlogPageCache::changeCounter($blog->id, $counter);
            $request->session()->put('blog_reactions.'.$blog->id, $next);
        }

        return redirect()->route('blogs.show', $slug)->with('reaction_saved', true);
    }

    private function sidebarData(): array
    {
        $publishedBlogs = Blog::visibleToPublic();

        $categories = Category::whereHas('blogs', function ($blogs) {
            $blogs->visibleToPublic();
        })->orderBy('name')->get();

        $tags = (clone $publishedBlogs)
            ->get(['tags'])
            ->flatMap(function (Blog $blog) {
                return $blog->tags ?? [];
            })
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $mostReadBlogs = (clone $publishedBlogs)
            ->orderByDesc('views_count')
            ->take(5)
            ->get();

        $latestBlogs = (clone $publishedBlogs)
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return compact('categories', 'tags', 'mostReadBlogs', 'latestBlogs');
    }
}
