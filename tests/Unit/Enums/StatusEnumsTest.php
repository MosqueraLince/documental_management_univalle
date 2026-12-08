<?php

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Enums\LoanStatusEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

it('implements Filament label, color, and heroicon contracts for DocumentConditionEnum', function () {
    expect(DocumentConditionEnum::cases())->toHaveCount(5);

    foreach (DocumentConditionEnum::cases() as $case) {
        expect($case)->toBeInstanceOf(HasLabel::class)
            ->and($case)->toBeInstanceOf(HasColor::class)
            ->and($case)->toBeInstanceOf(HasIcon::class)
            ->and($case->getLabel())->not->toBeEmpty()
            ->and($case->getIcon())->toStartWith('heroicon-');
    }

    expect(DocumentConditionEnum::GOOD->getLabel())->toBe('Bueno')
        ->and(DocumentConditionEnum::GOOD->getColor())->toBe('gray')
        ->and(DocumentConditionEnum::DAMAGED->getColor())->toBe('warning')
        ->and(DocumentConditionEnum::LOST->getLabel())->toBe('Extraviado')
        ->and(DocumentConditionEnum::LOST->getColor())->toBe('danger')
        ->and(DocumentConditionEnum::values())->toBe(['good', 'fair', 'damaged', 'restoration', 'lost']);
});

it('implements Filament label, color, and heroicon contracts for DocumentAvailabilityEnum', function () {
    expect(DocumentAvailabilityEnum::cases())->toHaveCount(3);

    foreach (DocumentAvailabilityEnum::cases() as $case) {
        expect($case)->toBeInstanceOf(HasLabel::class)
            ->and($case)->toBeInstanceOf(HasColor::class)
            ->and($case)->toBeInstanceOf(HasIcon::class)
            ->and($case->getIcon())->toStartWith('heroicon-');
    }

    expect(DocumentAvailabilityEnum::IN_ARCHIVE->getLabel())->toBe('En bodega')
        ->and(DocumentAvailabilityEnum::IN_ARCHIVE->getColor())->toBe('gray')
        ->and(DocumentAvailabilityEnum::ON_LOAN->getLabel())->toBe('En salida')
        ->and(DocumentAvailabilityEnum::ON_LOAN->getColor())->toBe('warning')
        ->and(DocumentAvailabilityEnum::LOST->getLabel())->toBe('Extraviado')
        ->and(DocumentAvailabilityEnum::LOST->getColor())->toBe('danger')
        ->and(DocumentAvailabilityEnum::values())->toBe(['in_archive', 'on_loan', 'lost']);
});

it('implements Filament label, color, and heroicon contracts for LoanStatusEnum', function () {
    expect(LoanStatusEnum::cases())->toHaveCount(4);

    foreach (LoanStatusEnum::cases() as $case) {
        expect($case)->toBeInstanceOf(HasLabel::class)
            ->and($case)->toBeInstanceOf(HasColor::class)
            ->and($case)->toBeInstanceOf(HasIcon::class)
            ->and($case->getIcon())->toStartWith('heroicon-');
    }

    expect(LoanStatusEnum::ACTIVE->getLabel())->toBe('Activo')
        ->and(LoanStatusEnum::DUE_SOON->getLabel())->toBe('Por vencer')
        ->and(LoanStatusEnum::OVERDUE->getLabel())->toBe('Vencido')
        ->and(LoanStatusEnum::CLOSED->getLabel())->toBe('Cerrado')
        ->and(LoanStatusEnum::values())->toBe(['active', 'due_soon', 'overdue', 'closed']);
});
