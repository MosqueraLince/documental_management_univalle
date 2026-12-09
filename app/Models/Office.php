<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description', 'is_active'])]
class Office extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function documentTypes(): BelongsToMany
    {
        return $this->belongsToMany(DocumentType::class, 'document_type_office')->withTimestamps();
    }

    public function shelfLevels(): HasMany
    {
        return $this->hasMany(ShelfLevel::class);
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
        $checks = [
            'document_types_exists' => fn (): bool => $this->documentTypes()->exists(),
            'shelf_levels_exists' => fn (): bool => $this->shelfLevels()->exists(),
            'boxes_exists' => fn (): bool => $this->boxes()->exists(),
            'documents_exists' => fn (): bool => $this->documents()->exists(),
        ];

        foreach ($checks as $attr => $fallback) {
            if (array_key_exists($attr, $this->attributes)) {
                if ((bool) $this->attributes[$attr]) {
                    return true;
                }

                continue;
            }

            if ($fallback()) {
                return true;
            }
        }

        return false;
    }
}
