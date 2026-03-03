<?php

namespace App\Models\Backend;

use Illuminate\Database\Eloquent\Model;

class FooterMenu extends Model
{
    protected $table = 'footer_menus';

    protected $fillable = ['header_text', 'title', 'url', 'is_active', 'open_in_new_tab', 'ordering', 'parent_id', 'icon'];

    protected $casts = [
        'header_text' => 'json',
        'title' => 'json',
        'is_active' => 'boolean',
        'open_in_new_tab' => 'boolean',
    ];

    public function getHeaderTextAttribute($value)
    {
        return json_decode($value, true);
    }

    public function setHeaderTextAttribute($value)
    {
        $this->attributes['header_text'] = json_encode($value);
    }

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
        return $this->belongsTo(FooterMenu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(FooterMenu::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('ordering');
    }


}
