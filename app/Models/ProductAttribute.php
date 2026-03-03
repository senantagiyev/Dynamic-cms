<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductAttribute extends Model
{
    protected $table = 'product_attributes'; 

    protected $fillable = [
        'product_id',
        'attribute_id',
        'value_number',
        'value_text',
        'value_boolean',
    ];

    protected $casts = [
        'value_text' => 'array', 
        'value_boolean' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function attribute()
    {
        return $this->belongsTo(Attribute::class);
    }
}
