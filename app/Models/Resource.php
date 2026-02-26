<?php

namespace App\Models;

use App\Traits\HasMediaUploads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Resource extends Model implements HasMedia
{
    use HasMediaUploads;

    protected $fillable = [
        'title',
        'slug',
        'primary_category_id',
        'is_featured',
        'status',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    public function registerMediaCollections(): void
    {
        $this->registerThumbnailCollection();
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->sharpen(10)
            ->performOnCollections('thumbnail');
    }

    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(ResourceCategory::class, 'primary_category_id');
    }

    public function secondaryCategories(): BelongsToMany
    {
        return $this->belongsToMany(ResourceCategory::class, 'category_resource', 'resource_id', 'category_id')
            ->withPivot('is_featured')
            ->withTimestamps();
    }

    public function relatedResources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'resource_related', 'resource_id', 'related_resource_id')
            ->withTimestamps();
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ResourceSection::class)->orderBy('sort_order');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ResourceFaq::class)->orderBy('sort_order');
    }

    public function learnMoreLinks(): HasMany
    {
        return $this->hasMany(ResourceLearnMoreLink::class)->orderBy('sort_order');
    }

    protected static function booted(): void
    {
        static::creating(function (Resource $model) {
            if (empty($model->slug) && ! empty($model->title)) {
                $model->slug = Str::slug($model->title);
            }
        });
    }
}
