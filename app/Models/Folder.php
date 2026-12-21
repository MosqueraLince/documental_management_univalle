<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['box_id', 'folder_number', 'start_date', 'end_date', 'notes'])]
class Folder extends Model
{
    public const MAX_FOLDERS_PER_BOX = 10;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'folder_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function box(): BelongsTo
    {
        return $this->belongsTo(Box::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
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

    public function hasManualDateRange(): bool
    {
        return $this->start_date !== null || $this->end_date !== null;
    }

    public function effectiveStartDate(): ?Carbon
    {
        if ($this->start_date !== null) {
            return $this->start_date;
        }

        if (array_key_exists('documents_min_start_date', $this->attributes)) {
            return $this->attributes['documents_min_start_date'] !== null
                ? Carbon::parse($this->attributes['documents_min_start_date'])
                : null;
        }

        if ($this->relationLoaded('documents')) {
            $min = $this->documents->min('start_date');

            return $min !== null ? Carbon::parse($min) : null;
        }

        $min = $this->documents()->min('start_date');

        return $min !== null ? Carbon::parse($min) : null;
    }

    public function effectiveEndDate(): ?Carbon
    {
        if ($this->end_date !== null) {
            return $this->end_date;
        }

        if (array_key_exists('documents_max_end_date', $this->attributes)) {
            return $this->attributes['documents_max_end_date'] !== null
                ? Carbon::parse($this->attributes['documents_max_end_date'])
                : null;
        }

        if ($this->relationLoaded('documents')) {
            $max = $this->documents->max('end_date');

            return $max !== null ? Carbon::parse($max) : null;
        }

        $max = $this->documents()->max('end_date');

        return $max !== null ? Carbon::parse($max) : null;
    }

    public function getLabelAttribute(): string
    {
        return "Carpeta {$this->folder_number}";
    }

    public function getEffectiveDateRangeLabelAttribute(): string
    {
        $start = $this->effectiveStartDate();
        $end = $this->effectiveEndDate();

        if ($start === null && $end === null) {
            return 'Sin fechas';
        }

        if ($start !== null && $end !== null) {
            if ($start->isSameDay($end)) {
                return $start->format('d/m/Y');
            }

            return "{$start->format('d/m/Y')} – {$end->format('d/m/Y')}";
        }

        return ($start ?? $end)->format('d/m/Y');
    }
}
