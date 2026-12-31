<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

class EmailReceived extends Model
{
    use MassPrunable;

    // table
    protected $table = 'emails_received';
    // fillable
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'message',
        'ip',
        'privacy'
    ];

    // rows older than 12 months are deleted every day by model:prune (see the privacy policy)
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subMonths(12));
    }
}
