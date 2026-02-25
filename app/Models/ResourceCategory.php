<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class ResourceCategory extends Model
{
    protected $table = 'resource_categories';

    protected $fillable = [
        'name',
        'slug',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'category_resource', 'category_id', 'resource_id')
            ->withPivot('is_featured')
            ->withTimestamps();
    }

    protected static function booted(): void
    {
        static::creating(function (ResourceCategory $model) {
            if (empty($model->slug) && ! empty($model->name)) {
                $model->slug = Str::slug($model->name);
            }
        });
    }
}
