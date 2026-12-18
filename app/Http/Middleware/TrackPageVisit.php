<?php

namespace App\Http\Middleware;

use App\Models\Blog;
use App\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackPageVisit
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $route = $request->route();
        $routeName = $route?->getName();
        $contentType = (string) $response->headers->get('Content-Type');
        $acceptsHtml = str_contains($request->header('Accept', ''), 'text/html');

        if (! $request->session()->has('impersonator_id') && $request->isMethod('GET') && $response->getStatusCode() < 400 && $acceptsHtml
            && str_contains($contentType, 'text/html')
            && ! str_starts_with((string) $routeName, 'admin.')
            && ! str_starts_with((string) $routeName, 'blogs.comments.')
            && ! str_starts_with((string) $routeName, 'comments.')) {
            $slug = $route?->parameter('slug');
            $blogId = $routeName === 'blogs.show' && is_string($slug)
                ? Blog::where('slug', $slug)->value('id')
                : null;

            PageVisit::create([
                'user_id' => Auth::id(),
                'blog_id' => $blogId,
                'path' => mb_substr(trim($request->path(), '/'), 0, 500),
                'route_name' => $routeName,
                'session_hash' => hash_hmac('sha256', $request->session()->getId(), (string) config('app.key')),
                'visited_at' => now(),
            ]);
        }

        return $response;
    }
}
