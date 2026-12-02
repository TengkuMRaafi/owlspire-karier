<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu kunjungan halaman publik (bukan bot, bukan admin/staf). */
class PageView extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['visited_at' => 'datetime'];

    public function career(): BelongsTo
    {
        return $this->belongsTo(Career::class, 'career_id');
    }
}
