<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    protected $fillable = [
        'code',
        'label',
        'type',
    ];

    protected $casts = [
        'label' => 'array',
    ];


    public function productAttributes()
    {
        return $this->hasMany(ProductAttribute::class);
    }
}
