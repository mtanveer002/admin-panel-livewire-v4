<?php

namespace App\Traits;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia as SpatieInteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HasMediaUploads
{
    use SpatieInteractsWithMedia;

    /**
     * Register media collections.
     * Override this method in your model to register specific collections.
     */
    public function registerMediaCollections(): void
    {
        // Override in model to register collections
    }


    /**
     * Helper method to register thumbnail collection with image validation.
     */
    protected function registerThumbnailCollection(): void
    {
        $this->addMediaCollection('thumbnail')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp']);
    }

    /**
     * Helper method to register file collection with PDF validation.
     */
    protected function registerFileCollection(string $collectionName = 'file'): void
    {
        $this->addMediaCollection($collectionName)
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf']);
    }
}
