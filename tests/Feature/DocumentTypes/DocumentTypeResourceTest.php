<?php

use App\Filament\Resources\DocumentTypes\Pages\ManageDocumentTypes;
use App\Filament\Resources\Offices\Pages\ManageOffices;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

it('renders the document types page and lists records with authorized offices', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-TH', 'name' => 'Talento Humano']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-01',
        'name' => 'Hojas de Vida',
        'retention_years' => 20,
    ]);
    $docType->offices()->attach($office->id);

    $this->actingAs($operator)
        ->get('/admin/document-types')
        ->assertOk()
        ->assertSee('Tipos Documentales');

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->assertCanSeeTableRecords([$docType]);
});

it('requires at least one authorized office and prevents duplicate document type names or trd codes', function () {
    $operator = User::factory()->create();
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'trd_code' => 'TRD-10',
            'name' => 'Sin Oficina',
            'offices' => [],
        ])
        ->assertHasActionErrors(['offices' => 'required']);

    // Single unique DocumentType authorized for multiple offices (no duplicated names in filters)
    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'trd_code' => 'TRD-10',
            'name' => 'Contratos',
            'offices' => [$officeA->id, $officeB->id],
            'retention_years' => 10,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    $created = DocumentType::query()->where('trd_code', 'TRD-10')->first();
    expect($created)->not->toBeNull()
        ->and($created->offices()->count())->toBe(2);

    // Duplicate trd_code or name is rejected globally
    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'trd_code' => 'TRD-10',
            'name' => 'Otro Nombre',
            'offices' => [$officeA->id],
            'is_active' => true,
        ])
        ->assertHasActionErrors(['trd_code' => 'unique']);

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'trd_code' => 'TRD-99',
            'name' => 'Contratos',
            'offices' => [$officeB->id],
            'is_active' => true,
        ])
        ->assertHasActionErrors(['name' => 'unique']);
});

it('blocks deleting an office that has document types associated', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-FIN', 'name' => 'Financiera']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-FIN-01',
        'name' => 'Egresos',
    ]);
    $docType->offices()->attach($office->id);

    expect($operator->can('delete', $office))->toBeFalse();

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->assertTableActionHidden(DeleteAction::class, $office);
});
