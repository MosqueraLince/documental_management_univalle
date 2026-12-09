<?php

use App\Filament\Resources\Boxes\Pages\CreateBox;
use App\Filament\Resources\Boxes\Pages\ListBoxes;
use App\Filament\Resources\DocumentTypes\Pages\ManageDocumentTypes;
use App\Filament\Resources\Shelves\Pages\EditShelf;
use App\Filament\Resources\Shelves\Pages\ListShelves;
use App\Models\Box;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use App\Services\Archive\BoxCatalogService;
use App\Services\Archive\ShelfService;
use Filament\Actions\DeleteAction;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('renders boxes list and creates a homogeneous box via Filament', function () {
    $operator = User::factory()->create();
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

    $this->actingAs($operator)
        ->get('/admin/boxes')
        ->assertOk()
        ->assertSee('Cajas');

    Livewire::actingAs($operator)
        ->test(CreateBox::class)
        ->fillForm([
            'code' => 'C-01',
            'label' => 'Egresos Enero 2026',
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'shelf_level_id' => $level->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $box = Box::query()->where('code', 'C-01')->first();
    expect($box)->not->toBeNull()
        ->and($box->office_id)->toBe($office->id)
        ->and($box->document_type_id)->toBe($docType->id)
        ->and($box->shelf_level_id)->toBe($level->id);

    Livewire::actingAs($operator)
        ->test(ListBoxes::class)
        ->assertCanSeeTableRecords([$box]);
});

it('rejects creating a box on a shelf level or document type from another office', function () {
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);

    $docTypeA = DocumentType::query()->create([
        'trd_code' => 'TRD-A',
        'name' => 'Contratos A',
    ]);
    $docTypeA->offices()->attach($officeA->id);

    $docTypeB = DocumentType::query()->create([
        'trd_code' => 'TRD-B',
        'name' => 'Contratos B',
    ]);
    $docTypeB->offices()->attach($officeB->id);

    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $levelB = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección B',
        'office_id' => $officeB->id,
    ]);

    $service = app(BoxCatalogService::class);

    // RN-02: Office A cannot store a box in Office B shelf level
    expect(fn () => $service->create([
        'code' => 'C-ERR-1',
        'office_id' => $officeA->id,
        'document_type_id' => $docTypeA->id,
        'shelf_level_id' => $levelB->id,
    ]))->toThrow(ValidationException::class);

    // RN-01: Office A cannot use DocumentType from Office B
    expect(fn () => $service->create([
        'code' => 'C-ERR-2',
        'office_id' => $officeA->id,
        'document_type_id' => $docTypeB->id,
        'shelf_level_id' => $levelB->id,
    ]))->toThrow(ValidationException::class);
});

it('blocks changing office or deleting a shelf level that contains boxes and protects parent catalogs', function () {
    $operator = User::factory()->create();
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);
    $docTypeA = DocumentType::query()->create([
        'trd_code' => 'TRD-A',
        'name' => 'Nómina',
    ]);
    $docTypeA->offices()->attach($officeA->id);
    $shelf = Shelf::query()->create(['code' => 'E3', 'name' => 'Estantería 3', 'total_levels' => 1]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección A',
        'office_id' => $officeA->id,
    ]);

    Box::query()->create([
        'code' => 'C-LOCK',
        'office_id' => $officeA->id,
        'document_type_id' => $docTypeA->id,
        'shelf_level_id' => $level->id,
    ]);

    $shelfService = app(ShelfService::class);

    // Cannot change office_id of an occupied level
    expect(fn () => $shelfService->update($shelf, [
        'code' => 'E3',
        'name' => 'Estantería 3',
        'total_levels' => 1,
        'levels' => [
            [
                'id' => $level->id,
                'code' => 'N1',
                'level_number' => 1,
                'section_name' => 'Sección B',
                'office_id' => $officeB->id,
            ],
        ],
    ]))->toThrow(ValidationException::class);

    // Cannot delete occupied level or shelf
    expect($operator->can('delete', $shelf))->toBeFalse()
        ->and($operator->can('delete', $docTypeA))->toBeFalse()
        ->and($operator->can('delete', $officeA))->toBeFalse();

    Livewire::actingAs($operator)
        ->test(ListShelves::class)
        ->assertTableActionHidden(DeleteAction::class, $shelf);

    Livewire::actingAs($operator)
        ->test(EditShelf::class, ['record' => $shelf->getRouteKey()])
        ->assertActionHidden(DeleteAction::class);

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->assertTableActionHidden(DeleteAction::class, $docTypeA);
});
