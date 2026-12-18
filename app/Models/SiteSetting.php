<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $guarded = [];

    private const CACHE_KEY = 'site-settings';

    public static function current(): self
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::firstOrCreate([]));
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
