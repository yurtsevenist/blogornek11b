<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserError extends Model
{
    protected $fillable = [
        'user_id', 'occurred_at', 'ip_address', 'user_agent', 'method', 'url',
        'exception', 'message', 'trace', 'status', 'fingerprint', 'source_file',
        'source_line', 'occurrence_count', 'last_seen_at', 'occurrences',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'occurrences' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
