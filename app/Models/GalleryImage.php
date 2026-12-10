<?php

namespace App\Models;

use App\Concerns\ClearsPublicCache;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryImage extends Model
{
    use ClearsPublicCache;

    /** Batas foto galeri (FR-05). */
    public const int MAX_IMAGES = 12;

    protected $guarded = [];

    protected function url(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->path ? Storage::disk('public')->url($this->path) : null);
    }
}
