<?php

use App\Filament\Resources\DocumentTypes\Pages\ManageDocumentTypes;
use App\Filament\Resources\Offices\Pages\ManageOffices;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

it('renders the document types page and lists records with eager-loaded office', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-TH', 'name' => 'Talento Humano']);
    $docType = DocumentType::query()->create([
        'office_id' => $office->id,
        'trd_code' => 'TRD-01',
        'name' => 'Hojas de Vida',
        'retention_years' => 20,
    ]);

    $this->actingAs($operator)
        ->get('/admin/document-types')
        ->assertOk()
        ->assertSee('Tipos Documentales (TRD)');

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->assertCanSeeTableRecords([$docType]);
});

it('requires an office and scopes trd_code uniqueness per office', function () {
    $operator = User::factory()->create();
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'trd_code' => 'TRD-10',
            'name' => 'Sin Oficina',
        ])
        ->assertHasActionErrors(['office_id' => 'required']);

    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'office_id' => $officeA->id,
            'trd_code' => 'TRD-10',
            'name' => 'Contratos Oficina A',
            'retention_years' => 10,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    // Same trd_code allowed in a different office
    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'office_id' => $officeB->id,
            'trd_code' => 'TRD-10',
            'name' => 'Contratos Oficina B',
            'retention_years' => 10,
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    // Same trd_code rejected within the same office
    Livewire::actingAs($operator)
        ->test(ManageDocumentTypes::class)
        ->callAction(CreateAction::class, data: [
            'office_id' => $officeA->id,
            'trd_code' => 'TRD-10',
            'name' => 'Otro Tipo A',
            'is_active' => true,
        ])
        ->assertHasActionErrors(['trd_code' => 'unique']);
});

it('blocks deleting an office that has document types associated', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-FIN', 'name' => 'Financiera']);
    DocumentType::query()->create([
        'office_id' => $office->id,
        'trd_code' => 'TRD-FIN-01',
        'name' => 'Egresos',
    ]);

    expect($operator->can('delete', $office))->toBeFalse();

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->assertTableActionHidden(DeleteAction::class, $office);
});
