<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'title', 'slug', 'description', 'image', 'gallery',
        'link_project', 'category', 'is_featured', 'urutan',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'gallery' => 'array',
    ];
}