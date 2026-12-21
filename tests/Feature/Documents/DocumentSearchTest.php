<?php

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use App\Services\Archive\DocumentCatalogService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('finds documents with accent-insensitive, stemmed, and typo-tolerant PostgreSQL search', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-TH', 'name' => 'Talento Humano']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-TH-01',
        'name' => 'Hojas de Vida',
    ]);
    $docType->offices()->attach($office->id);
    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección TH',
        'office_id' => $office->id,
    ]);
    $box = Box::query()->create([
        'code' => 'C-01',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'shelf_level_id' => $level->id,
    ]);
    $folder = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]);

    $service = app(DocumentCatalogService::class);
    $docNomina = $service->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Nómina Pública de Empleados Enero',
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-31',
    ]);
    $docContrato = $service->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Contratos de Prestación Académica',
        'start_date' => '2026-02-01',
        'end_date' => '2026-02-15',
    ]);
    $docGonzalez = $service->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Hoja de Vida — Carlos González',
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-10',
    ]);

    // Accent-insensitive search
    expect(Document::query()->searchByQuery('nomina publica')->pluck('id')->all())
        ->toContain($docNomina->id);

    // Spanish stemming ('contrato' matches 'Contratos')
    expect(Document::query()->searchByQuery('contrato')->pluck('id')->all())
        ->toContain($docContrato->id);

    // Typo tolerance via pg_trgm ('gonzales' matches 'González')
    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->searchTable('gonzales')
        ->assertCanSeeTableRecords([$docGonzalez])
        ->assertCanNotSeeTableRecords([$docNomina]);

    // Code search & Global Search (Ctrl+K)
    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->searchTable($docContrato->code)
        ->assertCanSeeTableRecords([$docContrato])
        ->assertCanNotSeeTableRecords([$docNomina]);

    expect(DocumentResource::getGlobalSearchResults('gonzales')->pluck('title')->all())
        ->toContain('Hoja de Vida — Carlos González');
});

it('filters documents by date range, office, document type, and availability', function () {
    $operator = User::factory()->create();
    $officeA = Office::query()->create(['code' => 'OF-A', 'name' => 'Oficina A']);
    $officeB = Office::query()->create(['code' => 'OF-B', 'name' => 'Oficina B']);

    $typeA = DocumentType::query()->create([
        'trd_code' => 'TRD-A1',
        'name' => 'Egresos',
    ]);
    $typeA->offices()->attach($officeA->id);

    $typeB = DocumentType::query()->create([
        'trd_code' => 'TRD-B1',
        'name' => 'Actas',
    ]);
    $typeB->offices()->attach($officeB->id);

    $shelf = Shelf::query()->create(['code' => 'E2', 'name' => 'Estantería 2', 'total_levels' => 5]);
    $levelA = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sec A',
        'office_id' => $officeA->id,
    ]);
    $levelB = $shelf->levels()->create([
        'code' => 'N2',
        'level_number' => 2,
        'section_name' => 'Sec B',
        'office_id' => $officeB->id,
    ]);

    $service = app(DocumentCatalogService::class);
    $docMatch = $service->create([
        'office_id' => $officeA->id,
        'document_type_id' => $typeA->id,
        'storage_mode' => 'loose',
        'shelf_level_id' => $levelA->id,
        'title' => 'Egreso Primer Semestre 2026',
        'start_date' => '2026-02-01',
        'end_date' => '2026-04-30',
    ]);
    $docOutsideDate = $service->create([
        'office_id' => $officeA->id,
        'document_type_id' => $typeA->id,
        'storage_mode' => 'loose',
        'shelf_level_id' => $levelA->id,
        'title' => 'Egreso Enero 2025',
        'start_date' => '2025-01-01',
        'end_date' => '2025-01-10',
    ]);
    $docOtherOffice = $service->create([
        'office_id' => $officeB->id,
        'document_type_id' => $typeB->id,
        'storage_mode' => 'loose',
        'shelf_level_id' => $levelB->id,
        'title' => 'Acta Marzo 2026',
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-15',
        'condition' => DocumentConditionEnum::LOST->value,
    ]);

    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->filterTable('document_date', [
            'from' => '2026-03-01',
            'until' => '2026-03-31',
        ])
        ->filterTable('office_id', $officeA->id)
        ->filterTable('document_type_id', $typeA->id)
        ->filterTable('availability', DocumentAvailabilityEnum::IN_ARCHIVE->value)
        ->assertCanSeeTableRecords([$docMatch])
        ->assertCanNotSeeTableRecords([$docOutsideDate, $docOtherOffice]);
});

it('avoids N+1 queries when rendering documents table with topographic routes', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-1', 'name' => 'Contabilidad']);
    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-1',
        'name' => 'Contratos',
    ]);
    $docType->offices()->attach($office->id);
    $shelf = Shelf::query()->create(['code' => 'E1', 'name' => 'Estantería 1', 'total_levels' => 5]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sec Contabilidad',
        'office_id' => $office->id,
    ]);
    $box = Box::query()->create([
        'code' => 'C-01',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'shelf_level_id' => $level->id,
    ]);
    $folder = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]);

    $service = app(DocumentCatalogService::class);
    foreach (range(1, 10) as $i) {
        $service->create([
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'storage_mode' => $i % 2 === 0 ? 'box' : 'loose',
            'box_id' => $i % 2 === 0 ? $box->id : null,
            'folder_id' => $i % 2 === 0 ? $folder->id : null,
            'shelf_level_id' => $i % 2 === 0 ? null : $level->id,
            'title' => "Expediente de Prueba {$i}",
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-10',
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->assertOk();

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    // Eager loading should keep total queries well under 20 regardless of 10 rows rendered
    expect(count($queries))->toBeLessThan(20);
});
