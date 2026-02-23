<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class EbookCategory extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Get the ebooks for the category.
     */
    public function ebooks()
    {
        return $this->hasMany(Ebook::class, 'category_id');
    }
}
