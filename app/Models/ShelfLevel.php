<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['shelf_id', 'office_id', 'code', 'section_name', 'level_number'])]
class ShelfLevel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level_number' => 'integer',
        ];
    }

    public function shelf(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function boxes(): HasMany
    {
        return $this->hasMany(Box::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function hasAssignedItems(): bool
    {
        return $this->boxes()->exists() || $this->documents()->exists();
    }

    public function getFullLabelAttribute(): string
    {
        $shelfCode = $this->relationLoaded('shelf') || $this->shelf ? $this->shelf?->code : '';
        $officeName = $this->office?->name ?? 'Sin oficina asignada';

        return trim("{$shelfCode} · {$this->code} · {$this->section_name} ({$officeName})", ' ·');
    }
}
