<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebBanner extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public static function current(): ?self
    {
        static::where('is_active', true)->whereNotNull('ends_at')->where('ends_at', '<=', now())->update(['is_active' => false]);

        return static::where('is_active', true)
            ->where(function ($query) { $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()); })
            ->where(function ($query) { $query->whereNull('ends_at')->orWhere('ends_at', '>', now()); })
            ->latest('id')->first();
    }
}
