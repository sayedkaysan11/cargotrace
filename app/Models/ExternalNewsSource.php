<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalNewsSource extends Model
{
    protected $fillable = [
        'name',
        'type',
        'endpoint',
        'is_active',
        'status',
        'last_synced_at',
        'articles_imported',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }
}
