<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsRevision extends Model
{
    use HasFactory;

    protected $fillable = [
        'entry_id',
        'snapshot',
        'changed_by',
        'change_note',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(CmsEntry::class, 'entry_id');
    }
}
