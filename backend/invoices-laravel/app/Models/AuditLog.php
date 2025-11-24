<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'entity_type',
        'entity_id',
        'action',
        'data',
        'user_id',
        'ip_address',
    ];

    protected $casts = [
        'data' => 'array',
    ];
}
