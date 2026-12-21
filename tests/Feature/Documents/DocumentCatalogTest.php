<?php

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Filament\Resources\Boxes\Pages\EditBox;
use App\Filament\Resources\Boxes\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Boxes\RelationManagers\FoldersRelationManager;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use App\Services\Archive\DocumentCatalogService;
use Filament\Actions\CreateAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function setupArchiveFixture(): array
{
    $office = Office::query()->create(['code' => 'OF-CONT', 'name' => 'Contabilidad']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-CONT-01',
        'name' => 'Contratos',
    ]);
    $docType->offices()->attach($office->id);

    $otherDocType = DocumentType::query()->create([
        'trd_code' => 'TRD-CONT-02',
        'name' => 'Egresos',
    ]);
    $otherDocType->offices()->attach($office->id);
    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección Contabilidad',
        'office_id' => $office->id,
    ]);
    $box = Box::query()->create([
        'code' => 'C-01',
        'label' => 'Contratos 2026',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'shelf_level_id' => $level->id,
    ]);
    $folder = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 2,
        'start_date' => '2026-01-01',
        'end_date' => '2026-06-30',
    ]);

    return compact('office', 'docType', 'otherDocType', 'shelf', 'level', 'box', 'folder');
}

it('catalogs a document inside a homogeneous box and folder and renders it in ListDocuments', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'box' => $box, 'folder' => $folder] = setupArchiveFixture();

    $this->actingAs($operator)
        ->get('/admin/documents')
        ->assertOk()
        ->assertSee('Documentos');

    Livewire::actingAs($operator)
        ->test(CreateDocument::class)
        ->fillForm([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'title' => 'Contrato CPS 001 - María Pérez',
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-15',
            'condition' => DocumentConditionEnum::GOOD->value,
            'storage_mode' => 'box',
            'box_id' => $box->id,
            'folder_id' => $folder->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $document = Document::query()->where('title', 'Contrato CPS 001 - María Pérez')->first();

    expect($document)->not->toBeNull()
        ->and($document->code)->toStartWith('DOC-')
        ->and($document->box_id)->toBe($box->id)
        ->and($document->folder_id)->toBe($folder->id)
        ->and($document->shelf_level_id)->toBeNull()
        ->and($document->date_range_label)->toBe('01/03/2026 – 15/03/2026')
        ->and($document->condition)->toBe(DocumentConditionEnum::GOOD)
        ->and($document->availability)->toBe(DocumentAvailabilityEnum::IN_ARCHIVE)
        ->and($document->topographic_location)->toContain('E1 · N1 · Sección Contabilidad · Caja C-01 · Carpeta 2');

    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->assertCanSeeTableRecords([$document]);
});

it('rejects placing a document inside a box of a different document type (RN-03)', function () {
    ['office' => $office, 'otherDocType' => $otherDocType, 'box' => $box, 'folder' => $folder] = setupArchiveFixture();

    $service = app(DocumentCatalogService::class);

    expect(fn () => $service->create([
        'office_id' => $office->id,
        'document_type_id' => $otherDocType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Egreso en caja de contratos',
        'start_date' => '2026-03-20',
        'end_date' => '2026-03-20',
    ]))->toThrow(ValidationException::class);
});

it('catalogs loose material directly on a shelf level without a box (HU-2.2 / RN-04)', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'level' => $level] = setupArchiveFixture();

    Livewire::actingAs($operator)
        ->test(CreateDocument::class)
        ->fillForm([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'title' => 'Libro empastado de actas 2025',
            'start_date' => '2025-01-10',
            'end_date' => '2025-11-10',
            'condition' => DocumentConditionEnum::FAIR->value,
            'storage_mode' => 'loose',
            'shelf_level_id' => $level->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $document = Document::query()->where('title', 'Libro empastado de actas 2025')->first();

    expect($document)->not->toBeNull()
        ->and($document->isLooseMaterial())->toBeTrue()
        ->and($document->box_id)->toBeNull()
        ->and($document->folder_id)->toBeNull()
        ->and($document->shelf_level_id)->toBe($level->id)
        ->and($document->topographic_location)->toContain('Material suelto');
});

it('preserves sticky context including folder when using createAnother for rapid cataloging', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'box' => $box, 'folder' => $folder] = setupArchiveFixture();

    Livewire::actingAs($operator)
        ->test(CreateDocument::class)
        ->fillForm([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'title' => 'Contrato 1',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-15',
            'condition' => DocumentConditionEnum::DAMAGED->value,
            'storage_mode' => 'box',
            'box_id' => $box->id,
            'folder_id' => $folder->id,
        ])
        ->call('createAnother')
        ->assertHasNoFormErrors()
        ->assertFormSet([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'storage_mode' => 'box',
            'box_id' => $box->id,
            'folder_id' => $folder->id,
            'title' => null,
            'start_date' => null,
            'end_date' => null,
            'condition' => DocumentConditionEnum::GOOD,
        ]);

    expect(Document::query()->count())->toBe(1);
});

it('allows quick document creation directly from Box DocumentsRelationManager and manages folders in FoldersRelationManager', function () {
    $operator = User::factory()->create();
    ['box' => $box, 'folder' => $folder] = setupArchiveFixture();

    Livewire::actingAs($operator)
        ->test(FoldersRelationManager::class, [
            'ownerRecord' => $box,
            'pageClass' => EditBox::class,
        ])
        ->callTableAction(CreateAction::class, data: [
            'folder_number' => 1,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
        ])
        ->assertHasNoTableActionErrors();

    expect($box->folders()->count())->toBe(2);

    Livewire::actingAs($operator)
        ->test(DocumentsRelationManager::class, [
            'ownerRecord' => $box,
            'pageClass' => EditBox::class,
        ])
        ->callTableAction(CreateAction::class, data: [
            'title' => 'Contrato rápido desde caja',
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-05',
            'folder_id' => $folder->id,
            'condition' => DocumentConditionEnum::GOOD->value,
        ])
        ->assertHasNoTableActionErrors();

    $document = Document::query()->where('title', 'Contrato rápido desde caja')->first();
    expect($document)->not->toBeNull()
        ->and($document->office_id)->toBe($box->office_id)
        ->and($document->document_type_id)->toBe($box->document_type_id)
        ->and($document->box_id)->toBe($box->id)
        ->and($document->folder_id)->toBe($folder->id);
});

it('synchronizes lost state and blocks marking an on-loan document as lost (HU-2.3 / RN-08)', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'box' => $box, 'folder' => $folder] = setupArchiveFixture();
    $service = app(DocumentCatalogService::class);

    $document = $service->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Contrato prueba extravío',
        'start_date' => '2026-06-01',
        'end_date' => '2026-06-01',
    ]);

    Livewire::actingAs($operator)
        ->test(EditDocument::class, ['record' => $document->getRouteKey()])
        ->fillForm([
            'condition' => DocumentConditionEnum::LOST->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($document->fresh()->availability)->toBe(DocumentAvailabilityEnum::LOST);

    // Recovering the document restores availability to IN_ARCHIVE
    $service->update($document->fresh(), [
        'condition' => DocumentConditionEnum::GOOD->value,
    ]);

    expect($document->fresh()->availability)->toBe(DocumentAvailabilityEnum::IN_ARCHIVE);

    // On-loan document cannot be marked as lost directly
    $document->update(['availability' => DocumentAvailabilityEnum::ON_LOAN]);

    expect(fn () => $service->update($document->fresh(), [
        'condition' => DocumentConditionEnum::LOST->value,
    ]))->toThrow(ValidationException::class);
});
