<?php

use App\Models\DocumentType;
use App\Models\Office;
use App\Models\Shelf;
use App\Services\Archive\BelongingValidationService;
use Illuminate\Validation\ValidationException;

it('allows compatible office, document type, and shelf level (RN-01 and RN-02)', function () {
    $office = Office::query()->create(['code' => 'OF-CONT', 'name' => 'Contabilidad']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-01',
        'name' => 'Egresos',
    ]);
    $docType->offices()->attach($office->id);

    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección Contabilidad',
        'office_id' => $office->id,
    ]);

    $service = app(BelongingValidationService::class);

    expect(fn () => $service->validateBoxPlacement($office->id, $docType->id, $level->id))
        ->not->toThrow(ValidationException::class);

    expect(fn () => $service->validateDocumentPlacement($office->id, $docType->id, null, $level->id))
        ->not->toThrow(ValidationException::class);
});

it('allows loose placement on a shared/unassigned shelf level (office_id null)', function () {
    $office = Office::query()->create(['code' => 'OF-TH', 'name' => 'Talento Humano']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-02',
        'name' => 'Nómina',
    ]);
    $docType->offices()->attach($office->id);

    $shelf = Shelf::query()->create(['code' => 'E2', 'name' => 'Estantería 2', 'total_levels' => 5]);
    $mixedLevel = $shelf->levels()->create([
        'code' => 'N3',
        'level_number' => 3,
        'section_name' => 'Zona Mixta',
        'office_id' => null,
    ]);

    $service = app(BelongingValidationService::class);

    expect(fn () => $service->validateDocumentPlacement($office->id, $docType->id, null, $mixedLevel->id))
        ->not->toThrow(ValidationException::class);
});

it('rejects document type not authorized for the office (RN-01)', function () {
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);
    $docTypeA = DocumentType::query()->create([
        'trd_code' => 'TRD-A1',
        'name' => 'Contratos A',
    ]);
    $docTypeA->offices()->attach($officeA->id);

    $service = app(BelongingValidationService::class);

    expect(fn () => $service->validateDocumentTypeBelongsToOffice($docTypeA->id, $officeB->id))
        ->toThrow(ValidationException::class);
});

it('rejects assigning a record to a shelf level owned by another office (RN-02)', function () {
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);
    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $levelA = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección A',
        'office_id' => $officeA->id,
    ]);

    $service = app(BelongingValidationService::class);

    expect(fn () => $service->validateShelfLevelAllowsOffice($levelA->id, $officeB->id))
        ->toThrow(ValidationException::class);
});

it('enforces XOR placement between box_id and shelf_level_id (RN-04)', function () {
    $office = Office::query()->create(['code' => 'OF-1', 'name' => 'Oficina 1']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-1',
        'name' => 'Actas',
    ]);
    $docType->offices()->attach($office->id);

    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección 1',
        'office_id' => $office->id,
    ]);

    $service = app(BelongingValidationService::class);

    expect(fn () => $service->validateDocumentPlacement($office->id, $docType->id, null, null))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->validateDocumentPlacement($office->id, $docType->id, 1, $level->id))
        ->toThrow(ValidationException::class);
});
