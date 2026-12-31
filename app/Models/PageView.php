<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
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
}
