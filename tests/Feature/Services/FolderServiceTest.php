<?php

use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\ShelfLevel;
use App\Services\Archive\FolderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createBoxForFolderService(): array
{
    $office = Office::query()->create(['code' => 'FS-01', 'name' => 'Oficina FS', 'is_active' => true]);
    $docType = DocumentType::query()->create(['trd_code' => 'TRD-FS', 'name' => 'Contratos FS', 'retention_years' => 10, 'is_active' => true]);
    $docType->offices()->attach($office->id);
    $shelf = Shelf::query()->create(['code' => 'EFS', 'name' => 'Estantería FS', 'total_levels' => 5]);
    $level = ShelfLevel::query()->create([
        'shelf_id' => $shelf->id,
        'office_id' => $office->id,
        'code' => 'N1',
        'section_name' => 'Sección FS',
        'level_number' => 1,
    ]);
    $box = Box::query()->create([
        'shelf_level_id' => $level->id,
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'code' => 'C-FS-01',
    ]);

    return [$office, $docType, $box];
}

it('creates folders up to 10 per box and blocks the 11th folder', function () {
    [, , $box] = createBoxForFolderService();
    $service = app(FolderService::class);

    for ($i = 1; $i <= 10; $i++) {
        $folder = $service->create($box, []);
        expect($folder->folder_number)->toBe($i);
    }

    expect($box->nextAvailableFolderNumber())->toBeNull();

    expect(fn () => $service->create($box, ['folder_number' => 10]))
        ->toThrow(ValidationException::class);
});

it('rejects duplicate folder number and invalid manual date ranges', function () {
    [, , $box] = createBoxForFolderService();
    $service = app(FolderService::class);

    $service->create($box, ['folder_number' => 3]);

    expect(fn () => $service->create($box, ['folder_number' => 3]))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->create($box, [
        'folder_number' => 4,
        'start_date' => '2026-08-10',
        'end_date' => '2026-08-01',
    ]))->toThrow(ValidationException::class);
});

it('returns a clear non-blocking warning when document dates fall outside folder effective range', function () {
    [$office, $docType, $box] = createBoxForFolderService();
    $service = app(FolderService::class);

    $folder = $service->create($box, [
        'folder_number' => 1,
        'start_date' => '2025-01-01',
        'end_date' => '2025-06-30',
    ]);

    expect($service->getDateMismatchWarning($folder, '2025-02-01', '2025-05-01'))->toBeNull();

    $warning = $service->getDateMismatchWarning($folder, '2024-12-01', '2025-03-01');

    expect($warning)->not->toBeNull()
        ->and($warning)->toContain('Advertencia')
        ->and($warning)->toContain('Carpeta 1')
        ->and($warning)->toContain('01/01/2025 – 30/06/2025');

    // Also works against derived range when manual range is null
    $derivedFolder = $service->create($box, ['folder_number' => 2]);
    Document::query()->create([
        'code' => 'DOC-FS-001',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box->id,
        'folder_id' => $derivedFolder->id,
        'title' => 'Documento base',
        'start_date' => '2026-01-01',
        'end_date' => '2026-03-31',
    ]);

    expect($service->getDateMismatchWarning($derivedFolder->fresh(), '2026-04-01', '2026-04-15'))
        ->toContain('Carpeta 2');
});
