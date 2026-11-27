<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Carbon\Carbon;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $latestUpdate = Blog::visibleToPublic()->max('updated_at');
        $latestUpdate = $latestUpdate ? Carbon::parse($latestUpdate)->toAtomString() : null;
        $entries = collect([
            ['url' => url('/'), 'lastmod' => $latestUpdate],
            ['url' => route('blogs.index'), 'lastmod' => $latestUpdate],
            ['url' => url('/hakkimda'), 'lastmod' => null],
            ['url' => url('/iletisim'), 'lastmod' => null],
        ]);

        $blogs = Blog::visibleToPublic()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get(['slug', 'updated_at', 'cover_image']);

        foreach ($blogs as $blog) {
            $image = $blog->cover_image
                ? (filter_var($blog->cover_image, FILTER_VALIDATE_URL) ? $blog->cover_image : url($blog->cover_image))
                : null;
            $entries->push([
                'url' => route('blogs.show', $blog->slug),
                'lastmod' => $blog->updated_at?->toAtomString(),
                'image' => $image,
            ]);
        }

        return response()->view('sitemap', compact('entries'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /login\nDisallow: /register\nDisallow: /forgot-password\nDisallow: /reset-password\nSitemap: ".route('seo.sitemap')."\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
