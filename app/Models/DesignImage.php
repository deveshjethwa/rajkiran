<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['design_id', 'path', 'caption', 'sort_order'])]
class DesignImage extends Model
{
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
