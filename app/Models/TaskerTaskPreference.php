<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskerTaskPreference extends Model
{
    protected $fillable = [
        'tasker_id',
        'task_id',
        'is_saved',
        'dismissed_at',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_saved' => 'boolean',
            'dismissed_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    public function tasker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tasker_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}

