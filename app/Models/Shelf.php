<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'total_levels', 'notes'])]
class Shelf extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_levels' => 'integer',
        ];
    }

    public function levels(): HasMany
    {
        return $this->hasMany(ShelfLevel::class)->orderBy('level_number');
    }

    public function hasAssignedItems(): bool
    {
        return $this->levels->contains(fn (ShelfLevel $level): bool => $level->hasAssignedItems());
    }
}
