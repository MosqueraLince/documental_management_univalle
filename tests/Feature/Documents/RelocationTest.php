<?php

use App\Filament\Resources\Boxes\Pages\ListBoxes;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Box;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\RelocationLog;
use App\Models\Shelf;
use App\Models\User;
use App\Services\Archive\DocumentCatalogService;
use App\Services\Archive\RelocationService;
use Filament\Actions\DeleteAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('relocates an individual document with mandatory reason and creates an immutable log', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-CONT', 'name' => 'Contabilidad']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-01',
        'name' => 'Contratos',
    ]);
    $docType->offices()->attach($office->id);
    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $level1 = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección Contabilidad 1',
        'office_id' => $office->id,
    ]);
    $level2 = $shelf->levels()->create([
        'code' => 'N2',
        'level_number' => 2,
        'section_name' => 'Sección Contabilidad 2',
        'office_id' => $office->id,
    ]);

    $box1 = Box::query()->create([
        'code' => 'C-01',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'shelf_level_id' => $level1->id,
    ]);
    $folder1 = Folder::query()->create([
        'box_id' => $box1->id,
        'folder_number' => 1,
    ]);
    $box2 = Box::query()->create([
        'code' => 'C-02',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'shelf_level_id' => $level2->id,
    ]);
    $folder2 = Folder::query()->create([
        'box_id' => $box2->id,
        'folder_number' => 5,
    ]);

    $document = app(DocumentCatalogService::class)->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box1->id,
        'folder_id' => $folder1->id,
        'title' => 'Contrato reubicable',
        'start_date' => '2026-02-01',
        'end_date' => '2026-02-10',
    ]);

    $relocationService = app(RelocationService::class);

    // Reason too short / missing is rejected
    expect(fn () => $relocationService->relocateDocument($document, [
        'storage_mode' => 'box',
        'to_box_id' => $box2->id,
        'to_folder_id' => $folder2->id,
        'reason' => 'corto',
    ], $operator->id))->toThrow(ValidationException::class);

    // Relocate via Filament table modal action
    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->callTableAction('relocate', $document, data: [
            'storage_mode' => 'box',
            'to_box_id' => $box2->id,
            'to_folder_id' => $folder2->id,
            'reason' => 'Reorganización por capacidad en estante 1',
        ])
        ->assertHasNoTableActionErrors();

    $freshDoc = $document->fresh(['box.shelfLevel.shelf', 'folder']);
    expect($freshDoc->box_id)->toBe($box2->id)
        ->and($freshDoc->folder_id)->toBe($folder2->id)
        ->and($freshDoc->topographic_location)->toContain('E1 · N2 · Sección Contabilidad 2 · Caja C-02 · Carpeta 5');

    $log = RelocationLog::query()->where('document_id', $document->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->from_box_id)->toBe($box1->id)
        ->and($log->to_box_id)->toBe($box2->id)
        ->and($log->from_folder_id)->toBe($folder1->id)
        ->and($log->to_folder_id)->toBe($folder2->id)
        ->and($log->from_shelf_level_id)->toBe($level1->id)
        ->and($log->to_shelf_level_id)->toBe($level2->id)
        ->and($log->moved_by)->toBe($operator->id);

    // RelocationLogPolicy is strictly immutable and DocumentPolicy blocks deleting documents with history
    expect($operator->can('update', $log))->toBeFalse()
        ->and($operator->can('delete', $log))->toBeFalse()
        ->and($operator->can('delete', $freshDoc))->toBeFalse();

    Livewire::actingAs($operator)
        ->test(EditDocument::class, ['record' => $freshDoc->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);
});

it('relocates an entire box and all contained documents automatically inherit the new level', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-TH', 'name' => 'Talento Humano']);
    $otherOffice = Office::query()->create(['code' => 'OF-OTRA', 'name' => 'Otra']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-TH-01',
        'name' => 'Hojas de Vida',
    ]);
    $docType->offices()->attach($office->id);
    $shelf = Shelf::query()->create(['code' => 'E2', 'name' => 'Estantería 2', 'total_levels' => 5]);
    $level1 = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección TH 1',
        'office_id' => $office->id,
    ]);
    $level2 = $shelf->levels()->create([
        'code' => 'N2',
        'level_number' => 2,
        'section_name' => 'Sección TH 2',
        'office_id' => $office->id,
    ]);
    $forbiddenLevel = $shelf->levels()->create([
        'code' => 'N3',
        'level_number' => 3,
        'section_name' => 'Sección Otra',
        'office_id' => $otherOffice->id,
    ]);

    $box = Box::query()->create([
        'code' => 'C-TH-01',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'shelf_level_id' => $level1->id,
    ]);
    $folder = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]);

    $docService = app(DocumentCatalogService::class);
    $doc1 = $docService->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Hoja de Vida 1',
        'start_date' => '2025-01-01',
        'end_date' => '2025-01-15',
    ]);
    $doc2 = $docService->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Hoja de Vida 2',
        'start_date' => '2025-02-01',
        'end_date' => '2025-02-20',
    ]);

    // RN-02: Cannot relocate box to a level belonging to another office
    expect(fn () => app(RelocationService::class)->relocateBox(
        $box,
        $forbiddenLevel->id,
        'Traslado indebido a otra oficina',
        $operator->id,
    ))->toThrow(ValidationException::class);

    // Valid box relocation via Filament table action
    Livewire::actingAs($operator)
        ->test(ListBoxes::class)
        ->callTableAction('relocateBox', $box, data: [
            'to_shelf_level_id' => $level2->id,
            'reason' => 'Reubicación completa de caja por humedad en nivel 1',
        ])
        ->assertHasNoTableActionErrors();

    expect($box->fresh()->shelf_level_id)->toBe($level2->id)
        ->and($doc1->fresh(['box.shelfLevel.shelf'])->topographic_location)->toContain('E2 · N2 · Sección TH 2 · Caja C-TH-01')
        ->and($doc2->fresh(['box.shelfLevel.shelf'])->topographic_location)->toContain('E2 · N2 · Sección TH 2 · Caja C-TH-01')
        ->and(RelocationLog::query()->where('box_id', $box->id)->count())->toBe(1)
        ->and(RelocationLog::query()->whereIn('document_id', [$doc1->id, $doc2->id])->count())->toBe(0);
});
