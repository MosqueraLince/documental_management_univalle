<?php

namespace App\Models;

use App\Enums\LoanStatusEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'document_id',
    'loan_code',
    'requester_name',
    'requester_office',
    'commitment_form_ref',
    'loan_date',
    'due_date',
    'returned_at',
    'certified_copy_delivered',
    'loan_notes',
    'return_notes',
    'registered_by',
    'closed_by',
])]
class DocumentLoan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'returned_at' => 'datetime',
            'certified_copy_delivered' => 'boolean',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function getStatusAttribute(): LoanStatusEnum
    {
        if ($this->returned_at !== null) {
            return LoanStatusEnum::CLOSED;
        }

        $today = today();

        if ($this->due_date->lt($today)) {
            return LoanStatusEnum::OVERDUE;
        }

        if ($this->due_date->lte($today->copy()->addDay())) {
            return LoanStatusEnum::DUE_SOON;
        }

        return LoanStatusEnum::ACTIVE;
    }

    public function isClosed(): bool
    {
        return $this->returned_at !== null;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    public function scopeActiveOnly(Builder $query): Builder
    {
        return $query->whereNull('returned_at')
            ->whereDate('due_date', '>', today()->addDay()->toDateString());
    }

    public function scopeDueSoon(Builder $query): Builder
    {
        return $query->whereNull('returned_at')
            ->whereDate('due_date', '>=', today()->toDateString())
            ->whereDate('due_date', '<=', today()->addDay()->toDateString());
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNull('returned_at')
            ->whereDate('due_date', '<', today()->toDateString());
    }

    public function scopeClosed(Builder $query): Builder
    {
        return $query->whereNotNull('returned_at');
    }
}
