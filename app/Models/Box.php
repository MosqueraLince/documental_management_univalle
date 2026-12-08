<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shelf_level_id', 'office_id', 'document_type_id', 'code', 'label', 'notes'])]
class Box extends Model
{
    public function shelfLevel(): BelongsTo
    {
        return $this->belongsTo(ShelfLevel::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function hasDocuments(): bool
    {
        return false;
    }

    public function getTopographicLocationAttribute(): string
    {
        $shelfCode = $this->shelfLevel?->shelf?->code ?? '—';
        $levelCode = $this->shelfLevel?->code ?? '—';
        $sectionName = $this->shelfLevel?->section_name ?? '—';

        return "{$shelfCode} · {$levelCode} · {$sectionName}";
    }
}
