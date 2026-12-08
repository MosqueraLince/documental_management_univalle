<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['office_id', 'trd_code', 'name', 'retention_years', 'description', 'is_active'])]
class DocumentType extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'retention_years' => 'integer',
            'is_active' => 'boolean',
        ];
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

    public function hasDependencies(): bool
    {
        $hasBoxes = array_key_exists('boxes_exists', $this->attributes)
            ? (bool) $this->attributes['boxes_exists']
            : ($this->relationLoaded('boxes') ? $this->boxes->isNotEmpty() : $this->boxes()->exists());

        $hasDocs = array_key_exists('documents_exists', $this->attributes)
            ? (bool) $this->attributes['documents_exists']
            : ($this->relationLoaded('documents') ? $this->documents->isNotEmpty() : $this->documents()->exists());

        return $hasBoxes || $hasDocs;
    }
}
