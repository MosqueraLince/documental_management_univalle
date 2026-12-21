<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'document_id',
    'box_id',
    'from_shelf_level_id',
    'from_box_id',
    'from_folder_id',
    'to_shelf_level_id',
    'to_box_id',
    'to_folder_id',
    'reason',
    'moved_by',
    'moved_at',
])]
class RelocationLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(Box::class);
    }

    public function fromShelfLevel(): BelongsTo
    {
        return $this->belongsTo(ShelfLevel::class, 'from_shelf_level_id');
    }

    public function fromBox(): BelongsTo
    {
        return $this->belongsTo(Box::class, 'from_box_id');
    }

    public function fromFolder(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'from_folder_id');
    }

    public function toShelfLevel(): BelongsTo
    {
        return $this->belongsTo(ShelfLevel::class, 'to_shelf_level_id');
    }

    public function toBox(): BelongsTo
    {
        return $this->belongsTo(Box::class, 'to_box_id');
    }

    public function toFolder(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'to_folder_id');
    }

    public function movedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
