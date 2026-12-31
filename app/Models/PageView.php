<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    use MassPrunable;

    //
    protected $fillable = [
        'path',
        'referrer',
        'utm_source',
        'country',
        'region',
        'city',
        'device',
        'browser',
        'os',
        'language',
        'visitor_hash'
    ];

    // rows older than 12 months are deleted every day by model:prune (see the privacy policy)
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subMonths(12));
    }
}
