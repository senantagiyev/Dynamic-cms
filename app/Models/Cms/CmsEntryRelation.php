<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsEntryRelation extends Model
{
    use HasFactory;

    protected $fillable = [
        'entry_id',
        'relation_field_id',
        'target_entry_id',
        'position',
        'morph_type',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(CmsEntry::class, 'entry_id');
    }

    public function targetEntry(): BelongsTo
    {
        return $this->belongsTo(CmsEntry::class, 'target_entry_id');
    }

    public function relationField(): BelongsTo
    {
        return $this->belongsTo(CmsField::class, 'relation_field_id');
    }
}
