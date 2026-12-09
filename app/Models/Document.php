<?php

namespace App\Models;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'code',
    'office_id',
    'document_type_id',
    'box_id',
    'shelf_level_id',
    'folder_number',
    'title',
    'document_date',
    'condition',
    'availability',
    'observations',
])]
class Document extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'folder_number' => 'integer',
            'condition' => DocumentConditionEnum::class,
            'availability' => DocumentAvailabilityEnum::class,
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(Box::class);
    }

    public function shelfLevel(): BelongsTo
    {
        return $this->belongsTo(ShelfLevel::class);
    }

    public function relocationLogs(): HasMany
    {
        return $this->hasMany(RelocationLog::class)->orderByDesc('moved_at');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(DocumentLoan::class)->orderByDesc('loan_date');
    }

    public function activeLoan(): HasOne
    {
        return $this->hasOne(DocumentLoan::class)->whereNull('returned_at');
    }

    public function effectiveShelfLevel(): ?ShelfLevel
    {
        return $this->box_id !== null ? $this->box?->shelfLevel : $this->shelfLevel;
    }

    public function isLooseMaterial(): bool
    {
        return $this->box_id === null;
    }

    public function getTopographicLocationAttribute(): string
    {
        $level = $this->effectiveShelfLevel();
        $shelfCode = $level?->shelf?->code ?? '—';
        $levelCode = $level?->code ?? '—';
        $section = $level?->section_name ?? '—';

        $parts = [$shelfCode, $levelCode, $section];

        if ($this->box_id !== null) {
            $parts[] = "Caja {$this->box?->code}";
        } else {
            $parts[] = 'Material suelto';
        }

        if ($this->folder_number !== null) {
            $parts[] = "Carpeta {$this->folder_number}";
        }

        return implode(' · ', $parts);
    }

    public function hasOperationalHistory(): bool
    {
        $hasRelocations = array_key_exists('relocation_logs_exists', $this->attributes)
            ? (bool) $this->attributes['relocation_logs_exists']
            : ($this->relationLoaded('relocationLogs')
                ? $this->relocationLogs->isNotEmpty()
                : $this->relocationLogs()->exists());

        $hasLoans = array_key_exists('loans_exists', $this->attributes)
            ? (bool) $this->attributes['loans_exists']
            : ($this->relationLoaded('loans')
                ? $this->loans->isNotEmpty()
                : $this->loans()->exists());

        return $hasRelocations || $hasLoans;
    }

    /**
     * Hybrid PostgreSQL 16 search combining tsvector (Spanish stemming + unaccent) and pg_trgm similarity.
     */
    public function scopeSearchByQuery(Builder $query, string $term): Builder
    {
        $clean = trim($term);

        if ($clean === '') {
            return $query;
        }

        $likePattern = "%{$clean}%";

        return $query
            ->where(function (Builder $subQuery) use ($clean, $likePattern): void {
                $subQuery
                    ->whereRaw("search_vector @@ websearch_to_tsquery('spanish', immutable_unaccent(?))", [$clean])
                    ->orWhereRaw('word_similarity(lower(immutable_unaccent(?)), lower(immutable_unaccent(title))) > 0.3', [$clean])
                    ->orWhereRaw('immutable_unaccent(code) ILIKE immutable_unaccent(?)', [$likePattern]);
            })
            ->orderByRaw(
                "COALESCE(ts_rank(search_vector, websearch_to_tsquery('spanish', immutable_unaccent(?))), 0) + word_similarity(lower(immutable_unaccent(?)), lower(immutable_unaccent(title))) DESC",
                [$clean, $clean],
            );
    }
}
