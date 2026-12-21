<?php

use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\ShelfLevel;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function expectDatabaseError(callable $callback): void
{
    expect(fn () => DB::transaction($callback))->toThrow(QueryException::class);
}

function makeBoxContext(): array
{
    $office = Office::query()->create([
        'code' => 'OF-01',
        'name' => 'Contabilidad',
        'is_active' => true,
    ]);

    $docType = DocumentType::query()->create([
        'trd_code' => 'TRD-01',
        'name' => 'Contratos',
        'retention_years' => 10,
        'is_active' => true,
    ]);
    $docType->offices()->attach($office->id);

    $shelf = Shelf::query()->create([
        'code' => 'E1',
        'name' => 'Estantería 1',
        'total_levels' => 5,
    ]);

    $level = ShelfLevel::query()->create([
        'shelf_id' => $shelf->id,
        'office_id' => $office->id,
        'code' => 'N1',
        'section_name' => 'Sección Contabilidad',
        'level_number' => 1,
    ]);

    $box = Box::query()->create([
        'shelf_level_id' => $level->id,
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'code' => 'C-01',
        'label' => 'Contratos 2026',
    ]);

    return [$office, $docType, $level, $box];
}

it('enforces folder number range 1..10 and uniqueness per box at database level', function () {
    [, , , $box] = makeBoxContext();

    $folder1 = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]);

    expect($folder1->folder_number)->toBe(1)
        ->and($box->nextAvailableFolderNumber())->toBe(2);

    expectDatabaseError(fn () => Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 0,
    ]));

    expectDatabaseError(fn () => Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 11,
    ]));

    expectDatabaseError(fn () => Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]));
});

it('enforces date range coherence on folders and documents and composite folder-box integrity', function () {
    [$office, $docType, $level, $box1] = makeBoxContext();

    $box2 = Box::query()->create([
        'shelf_level_id' => $level->id,
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'code' => 'C-02',
    ]);

    expectDatabaseError(fn () => Folder::query()->create([
        'box_id' => $box1->id,
        'folder_number' => 1,
        'start_date' => '2026-06-01',
        'end_date' => '2026-05-01',
    ]));

    $folderInBox1 = Folder::query()->create([
        'box_id' => $box1->id,
        'folder_number' => 1,
    ]);

    $folderInBox2 = Folder::query()->create([
        'box_id' => $box2->id,
        'folder_number' => 1,
    ]);

    // Reject document in box without folder_id
    expectDatabaseError(fn () => Document::query()->create([
        'code' => 'DOC-2026-0001',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box1->id,
        'folder_id' => null,
        'shelf_level_id' => null,
        'title' => 'Sin carpeta',
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-31',
    ]));

    // Reject document pointing to folder of another box
    expectDatabaseError(fn () => Document::query()->create([
        'code' => 'DOC-2026-0002',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box1->id,
        'folder_id' => $folderInBox2->id,
        'shelf_level_id' => null,
        'title' => 'Carpeta de otra caja',
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-31',
    ]));

    // Reject document with end_date < start_date
    expectDatabaseError(fn () => Document::query()->create([
        'code' => 'DOC-2026-0003',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box1->id,
        'folder_id' => $folderInBox1->id,
        'shelf_level_id' => null,
        'title' => 'Fechas invertidas',
        'start_date' => '2026-05-10',
        'end_date' => '2026-05-01',
    ]));

    // Valid document inside box1 + folderInBox1
    $doc = Document::query()->create([
        'code' => 'DOC-2026-0004',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box1->id,
        'folder_id' => $folderInBox1->id,
        'shelf_level_id' => null,
        'title' => 'Contrato válido',
        'start_date' => '2026-02-01',
        'end_date' => '2026-04-30',
    ]);

    expect($doc->date_range_label)->toBe('01/02/2026 – 30/04/2026')
        ->and($doc->fresh(['box.shelfLevel.shelf', 'folder'])->topographic_location)
        ->toBe('E1 · N1 · Sección Contabilidad · Caja C-01 · Carpeta 1');
});

it('derives folder date range from documents when empty and prioritizes manual range when defined', function () {
    [$office, $docType, , $box] = makeBoxContext();

    $folder = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]);

    expect($folder->effective_date_range_label)->toBe('Sin fechas')
        ->and($folder->hasManualDateRange())->toBeFalse();

    Document::query()->create([
        'code' => 'DOC-2026-0010',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Doc A',
        'start_date' => '2025-03-01',
        'end_date' => '2025-06-30',
    ]);

    Document::query()->create([
        'code' => 'DOC-2026-0011',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Doc B',
        'start_date' => '2025-01-15',
        'end_date' => '2025-11-20',
    ]);

    $folder->refresh();

    expect($folder->effectiveStartDate()?->format('Y-m-d'))->toBe('2025-01-15')
        ->and($folder->effectiveEndDate()?->format('Y-m-d'))->toBe('2025-11-20')
        ->and($folder->effective_date_range_label)->toBe('15/01/2025 – 20/11/2025');

    // Manual override
    $folder->update([
        'start_date' => '2025-01-01',
        'end_date' => '2025-12-31',
    ]);

    expect($folder->hasManualDateRange())->toBeTrue()
        ->and($folder->effective_date_range_label)->toBe('01/01/2025 – 31/12/2025');

    // Clear manual range -> falls back to derived
    $folder->update([
        'start_date' => null,
        'end_date' => null,
    ]);

    expect($folder->hasManualDateRange())->toBeFalse()
        ->and($folder->effective_date_range_label)->toBe('15/01/2025 – 20/11/2025');
});

it('protects folders with documents and boxes with folders via policies', function () {
    [$office, $docType, , $box] = makeBoxContext();
    $user = User::factory()->create();

    expect($user->can('delete', $box))->toBeTrue();

    $folder = Folder::query()->create([
        'box_id' => $box->id,
        'folder_number' => 1,
    ]);

    expect($user->can('delete', $box->fresh()))->toBeFalse()
        ->and($user->can('delete', $folder))->toBeTrue();

    Document::query()->create([
        'code' => 'DOC-2026-0020',
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Doc protegido',
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-01',
    ]);

    expect($user->can('delete', $folder->fresh()))->toBeFalse();
});
