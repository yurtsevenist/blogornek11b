<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogComment extends Model
{
    protected $fillable = ['blog_id', 'user_id', 'parent_id', 'body', 'status', 'seed_key'];

    public function blog(): BelongsTo
    {
        return $this->belongsTo(Blog::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->where('status', 'visible')->oldest();
    }

    public function allReplies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(BlogCommentReaction::class);
    }

    public function likes(): HasMany
    {
        return $this->reactions()->where('reaction', 'like');
    }

    public function dislikes(): HasMany
    {
        return $this->reactions()->where('reaction', 'dislike');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(BlogCommentReport::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'visible');
    }
}
