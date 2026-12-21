<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class)->orderBy('folder_number');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function relocationLogs(): HasMany
    {
        return $this->hasMany(RelocationLog::class)->orderByDesc('moved_at');
    }

    public function hasDocuments(): bool
    {
        if (array_key_exists('documents_exists', $this->attributes)) {
            return (bool) $this->attributes['documents_exists'];
        }

        if ($this->relationLoaded('documents')) {
            return $this->documents->isNotEmpty();
        }

        return $this->documents()->exists();
    }

    public function hasFolders(): bool
    {
        if (array_key_exists('folders_exists', $this->attributes)) {
            return (bool) $this->attributes['folders_exists'];
        }

        if ($this->relationLoaded('folders')) {
            return $this->folders->isNotEmpty();
        }

        return $this->folders()->exists();
    }

    public function nextAvailableFolderNumber(): ?int
    {
        $usedNumbers = $this->relationLoaded('folders')
            ? $this->folders->pluck('folder_number')->all()
            : $this->folders()->pluck('folder_number')->all();

        for ($number = 1; $number <= Folder::MAX_FOLDERS_PER_BOX; $number++) {
            if (! in_array($number, $usedNumbers, true)) {
                return $number;
            }
        }

        return null;
    }

    public function getTopographicLocationAttribute(): string
    {
        $shelfCode = $this->shelfLevel?->shelf?->code ?? '—';
        $levelCode = $this->shelfLevel?->code ?? '—';
        $sectionName = $this->shelfLevel?->section_name ?? '—';

        return "{$shelfCode} · {$levelCode} · {$sectionName}";
    }
}
