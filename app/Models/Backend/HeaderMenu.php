<?php

namespace App\Models\Backend;

use Illuminate\Database\Eloquent\Model;

class HeaderMenu extends Model
{
    protected $table = 'header_menus';

    protected $fillable = ['title', 'url', 'is_active', 'open_in_new_tab', 'ordering', 'parent_id'];

    protected $casts = [
        'title' => 'json',
        'is_active' => 'boolean',
        'open_in_new_tab' => 'boolean',
    ];

    public function getTitleAttribute($value)
    {
        return json_decode($value, true);
    }

    public function setTitleAttribute($value)
    {
        $this->attributes['title'] = json_encode($value);
    }

    public function parent()
    {
        return $this->belongsTo(HeaderMenu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(HeaderMenu::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('ordering');
    }
}
