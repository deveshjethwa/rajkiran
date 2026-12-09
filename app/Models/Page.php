<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'subtitle', 'content', 'image', 'meta_title', 'meta_description', 'is_active'])]
class Page extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
