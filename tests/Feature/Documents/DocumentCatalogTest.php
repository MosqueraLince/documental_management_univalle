<?php

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Filament\Resources\Boxes\Pages\EditBox;
use App\Filament\Resources\Boxes\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentType;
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
        'office_id' => $office->id,
        'trd_code' => 'TRD-CONT-01',
        'name' => 'Contratos',
    ]);
    $otherDocType = DocumentType::query()->create([
        'office_id' => $office->id,
        'trd_code' => 'TRD-CONT-02',
        'name' => 'Egresos',
    ]);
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

    return compact('office', 'docType', 'otherDocType', 'shelf', 'level', 'box');
}

it('catalogs a document inside a homogeneous box and renders it in ListDocuments', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'box' => $box] = setupArchiveFixture();

    $this->actingAs($operator)
        ->get('/admin/documents')
        ->assertOk()
        ->assertSee('Inventario Documental');

    Livewire::actingAs($operator)
        ->test(CreateDocument::class)
        ->fillForm([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'title' => 'Contrato CPS 001 - María Pérez',
            'document_date' => '2026-03-15',
            'condition' => DocumentConditionEnum::GOOD->value,
            'storage_mode' => 'box',
            'box_id' => $box->id,
            'folder_label' => 'Carpeta 2',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $document = Document::query()->where('title', 'Contrato CPS 001 - María Pérez')->first();

    expect($document)->not->toBeNull()
        ->and($document->code)->toStartWith('DOC-')
        ->and($document->box_id)->toBe($box->id)
        ->and($document->shelf_level_id)->toBeNull()
        ->and($document->folder_label)->toBe('Carpeta 2')
        ->and($document->condition)->toBe(DocumentConditionEnum::GOOD)
        ->and($document->availability)->toBe(DocumentAvailabilityEnum::IN_ARCHIVE)
        ->and($document->topographic_location)->toContain('E1 · N1 · Sección Contabilidad · Caja C-01 · Carpeta 2');

    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->assertCanSeeTableRecords([$document]);
});

it('rejects placing a document inside a box of a different document type (RN-03)', function () {
    ['office' => $office, 'otherDocType' => $otherDocType, 'box' => $box] = setupArchiveFixture();

    $service = app(DocumentCatalogService::class);

    expect(fn () => $service->create([
        'office_id' => $office->id,
        'document_type_id' => $otherDocType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'title' => 'Egreso en caja de contratos',
        'document_date' => '2026-03-20',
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
            'document_date' => '2025-11-10',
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
        ->and($document->shelf_level_id)->toBe($level->id)
        ->and($document->topographic_location)->toContain('Material suelto');
});

it('preserves sticky context when using createAnother for rapid cataloging', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'box' => $box] = setupArchiveFixture();

    Livewire::actingAs($operator)
        ->test(CreateDocument::class)
        ->fillForm([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'title' => 'Contrato 1',
            'document_date' => '2026-04-01',
            'condition' => DocumentConditionEnum::DAMAGED->value,
            'storage_mode' => 'box',
            'box_id' => $box->id,
            'folder_label' => 'Carpeta 1',
        ])
        ->call('createAnother')
        ->assertHasNoFormErrors()
        ->assertFormSet([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'storage_mode' => 'box',
            'box_id' => $box->id,
            'title' => null,
            'document_date' => null,
            'folder_label' => null,
            'condition' => DocumentConditionEnum::GOOD,
        ]);

    expect(Document::query()->count())->toBe(1);
});

it('allows quick document creation directly from Box DocumentsRelationManager', function () {
    $operator = User::factory()->create();
    ['box' => $box] = setupArchiveFixture();

    Livewire::actingAs($operator)
        ->test(DocumentsRelationManager::class, [
            'ownerRecord' => $box,
            'pageClass' => EditBox::class,
        ])
        ->callTableAction(CreateAction::class, data: [
            'title' => 'Contrato rápido desde caja',
            'document_date' => '2026-05-05',
            'folder_label' => 'Carpeta 3',
            'condition' => DocumentConditionEnum::GOOD->value,
        ])
        ->assertHasNoTableActionErrors();

    $document = Document::query()->where('title', 'Contrato rápido desde caja')->first();
    expect($document)->not->toBeNull()
        ->and($document->office_id)->toBe($box->office_id)
        ->and($document->document_type_id)->toBe($box->document_type_id)
        ->and($document->box_id)->toBe($box->id);
});

it('synchronizes lost state and blocks marking an on-loan document as lost (HU-2.3 / RN-08)', function () {
    $operator = User::factory()->create();
    ['office' => $office, 'docType' => $docType, 'box' => $box] = setupArchiveFixture();
    $service = app(DocumentCatalogService::class);

    $document = $service->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'title' => 'Contrato prueba extravío',
        'document_date' => '2026-06-01',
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
