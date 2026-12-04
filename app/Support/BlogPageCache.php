<?php

namespace App\Support;

use App\Models\Blog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BlogPageCache
{
    private const MAX_ENTRIES = 100;
    private const INDEX_KEY = 'blog-page-cache:lru-index';
    private const LOCK_KEY = 'blog-page-cache:maintenance-lock';

    public static function findPublished(string $slug): ?Blog
    {
        $key = self::entryKey($slug);
        $blog = Cache::get($key);

        if ($blog instanceof Blog) {
            self::touch($key);
            return $blog;
        }

        return Cache::lock(self::LOCK_KEY, 30)->block(10, function () use ($slug, $key) {
            $cached = Cache::get($key);
            if ($cached instanceof Blog) {
                self::touchIndex($key);
                return $cached;
            }

            $blog = Blog::with(['categories', 'user'])
                ->visibleToPublic()
                ->where('slug', $slug)
                ->first();

            if (! $blog) {
                return null;
            }

            $blog->content = BlogHtml::sanitize($blog->content);
            Cache::forever($key, $blog);
            self::touchIndex($key);
            self::evictExcessEntries();

            return $blog;
        });
    }

    /**
     * Persist a counter immediately, then update any cached copy of the blog.
     * This keeps counts safe if the cache is cleared outside the application.
     */
    public static function changeCounter(int $blogId, string $column, int $amount = 1): int
    {
        if (! in_array($column, ['views_count', 'likes_count', 'dislikes_count'], true) || $amount === 0) {
            return 0;
        }

        return Cache::lock(self::LOCK_KEY, 30)->block(10, function () use ($blogId, $column, $amount) {
            $query = DB::table('blogs')->where('id', $blogId);
            if ($amount > 0) {
                $query->increment($column, $amount);
            } else {
                $query->where($column, '>=', abs($amount))->decrement($column, abs($amount));
            }

            $index = Cache::get(self::INDEX_KEY, []);

            foreach (array_keys($index) as $key) {
                $cached = Cache::get($key);
                if ($cached instanceof Blog && (int) $cached->id === $blogId) {
                    $value = max(0, (int) $cached->getAttribute($column) + $amount);
                    $cached->setAttribute($column, $value);
                    Cache::forever($key, $cached);
                    return $value;
                }
            }

            return (int) (DB::table('blogs')->where('id', $blogId)->value($column) ?? 0);
        });
    }

    public static function forgetSlug(string $slug): void
    {
        $key = self::entryKey($slug);
        Cache::lock(self::LOCK_KEY, 30)->block(10, function () use ($key) {
            Cache::forget($key);
            $index = Cache::get(self::INDEX_KEY, []);
            unset($index[$key]);
            Cache::forever(self::INDEX_KEY, $index);
        });
    }

    private static function touch(string $key): void
    {
        Cache::lock(self::LOCK_KEY, 30)->block(10, function () use ($key) {
            self::touchIndex($key);
        });
    }

    private static function touchIndex(string $key): void
    {
        $index = Cache::get(self::INDEX_KEY, []);
        $index[$key] = microtime(true);
        Cache::forever(self::INDEX_KEY, $index);
    }

    private static function evictExcessEntries(): void
    {
        $index = Cache::get(self::INDEX_KEY, []);
        asort($index, SORT_NUMERIC);

        while (count($index) > self::MAX_ENTRIES) {
            $oldestKey = array_key_first($index);
            Cache::forget($oldestKey);
            unset($index[$oldestKey]);
        }

        Cache::forever(self::INDEX_KEY, $index);
    }

    private static function entryKey(string $slug): string
    {
        return 'blog-page-cache:entry:'.sha1($slug);
    }
}
