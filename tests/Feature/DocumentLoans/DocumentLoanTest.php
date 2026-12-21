<?php

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Enums\LoanStatusEnum;
use App\Filament\Resources\DocumentLoans\DocumentLoanResource;
use App\Filament\Resources\DocumentLoans\Pages\CreateDocumentLoan;
use App\Filament\Resources\DocumentLoans\Pages\ListDocumentLoans;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentLoan;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use App\Services\Archive\DocumentCatalogService;
use App\Services\Loans\DocumentLoanService;
use App\Services\Loans\LoanReportService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function createLoanableDocument(DocumentConditionEnum $condition = DocumentConditionEnum::GOOD): Document
{
    $office = Office::query()->firstOrCreate(
        ['code' => 'OF-CONT'],
        ['name' => 'Contabilidad'],
    );
    $docType = DocumentType::query()->firstOrCreate(
        ['trd_code' => 'TRD-01'],
        ['name' => 'Contratos'],
    );
    $docType->offices()->syncWithoutDetaching([$office->id]);
    $shelf = Shelf::query()->firstOrCreate(
        ['code' => 'E1'],
        ['name' => 'Estantería 1', 'total_levels' => 5],
    );
    $level = $shelf->levels()->firstOrCreate(
        ['code' => 'N1'],
        ['level_number' => 1, 'section_name' => 'Sección Contabilidad', 'office_id' => $office->id],
    );
    $box = Box::query()->firstOrCreate(
        ['code' => 'C-01'],
        [
            'office_id' => $office->id,
            'document_type_id' => $docType->id,
            'shelf_level_id' => $level->id,
        ],
    );
    $folder = Folder::query()->firstOrCreate(
        ['box_id' => $box->id, 'folder_number' => 1],
    );

    return app(DocumentCatalogService::class)->create([
        'office_id' => $office->id,
        'document_type_id' => $docType->id,
        'storage_mode' => 'box',
        'box_id' => $box->id,
        'folder_id' => $folder->id,
        'title' => 'Contrato de Prueba '.uniqid(),
        'start_date' => '2026-04-01',
        'end_date' => '2026-04-01',
        'condition' => $condition->value,
    ]);
}

it('registers a physical loan from DocumentsTable and sets availability to ON_LOAN', function () {
    $operator = User::factory()->create();
    $document = createLoanableDocument();

    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->callTableAction('registerLoan', $document, data: [
            'requester_name' => 'Carlos Ruiz',
            'requester_office' => 'Talento Humano',
            'commitment_form_ref' => 'PL-2026-001',
            'loan_date' => '2026-05-04',
            'loan_notes' => 'Copia autenticada para proceso disciplinario',
        ])
        ->assertHasNoTableActionErrors();

    $loan = DocumentLoan::query()->where('document_id', $document->id)->first();
    expect($loan)->not->toBeNull()
        ->and($loan->loan_code)->toStartWith('SAL-')
        ->and($loan->due_date->toDateString())->toBe('2026-05-11')
        ->and($document->fresh()->availability)->toBe(DocumentAvailabilityEnum::ON_LOAN);

    // Contextual action should now be hidden on DocumentsTable
    Livewire::actingAs($operator)
        ->test(ListDocuments::class)
        ->assertTableActionHidden('registerLoan', $document);
});

it('blocks concurrent loans for the same document and loans for lost documents (RN-05 / RN-08)', function () {
    $operator = User::factory()->create();
    $docAvailable = createLoanableDocument();
    $docLost = createLoanableDocument(DocumentConditionEnum::LOST);
    $loanService = app(DocumentLoanService::class);

    // Lost document cannot be loaned
    expect(fn () => $loanService->registerLoan([
        'document_id' => $docLost->id,
        'requester_name' => 'Ana Gómez',
        'requester_office' => 'Rectoría',
        'commitment_form_ref' => 'PL-002',
        'loan_date' => '2026-05-04',
    ], $operator->id))->toThrow(ValidationException::class);

    // First loan succeeds
    $loanService->registerLoan([
        'document_id' => $docAvailable->id,
        'requester_name' => 'Ana Gómez',
        'requester_office' => 'Rectoría',
        'commitment_form_ref' => 'PL-003',
        'loan_date' => '2026-05-04',
    ], $operator->id);

    // Second active loan for same document is blocked
    expect(fn () => $loanService->registerLoan([
        'document_id' => $docAvailable->id,
        'requester_name' => 'Pedro Pérez',
        'requester_office' => 'Contabilidad',
        'commitment_form_ref' => 'PL-004',
        'loan_date' => '2026-05-05',
    ], $operator->id))->toThrow(ValidationException::class);
});

it('closes a loan upon return and certified copy confirmation, restoring availability', function () {
    $operator = User::factory()->create();
    $document = createLoanableDocument();
    $loan = app(DocumentLoanService::class)->registerLoan([
        'document_id' => $document->id,
        'requester_name' => 'Laura Díaz',
        'requester_office' => 'Jurídica',
        'commitment_form_ref' => 'PL-010',
        'loan_date' => today()->toDateString(),
    ], $operator->id);

    Livewire::actingAs($operator)
        ->test(ListDocumentLoans::class)
        ->callTableAction('closeLoan', $loan, data: [
            'returned_at' => now()->toDateTimeString(),
            'certified_copy_delivered' => true,
            'return_notes' => 'Original devuelto en buen estado.',
        ])
        ->assertHasNoTableActionErrors();

    $freshLoan = $loan->fresh();
    expect($freshLoan->isClosed())->toBeTrue()
        ->and($freshLoan->certified_copy_delivered)->toBeTrue()
        ->and($freshLoan->status)->toBe(LoanStatusEnum::CLOSED)
        ->and($document->fresh()->availability)->toBe(DocumentAvailabilityEnum::IN_ARCHIVE);
});

it('detects overdue loans in real time, populates tabs, and sets navigation badge', function () {
    $operator = User::factory()->create();
    $docOverdue = createLoanableDocument();
    $docActive = createLoanableDocument();

    $overdueLoan = DocumentLoan::query()->create([
        'document_id' => $docOverdue->id,
        'loan_code' => 'SAL-TEST-001',
        'requester_name' => 'Usuario Vencido',
        'requester_office' => 'Jurídica',
        'commitment_form_ref' => 'PL-901',
        'loan_date' => today()->subDays(10)->toDateString(),
        'due_date' => today()->subDays(2)->toDateString(),
        'registered_by' => $operator->id,
    ]);

    $activeLoan = DocumentLoan::query()->create([
        'document_id' => $docActive->id,
        'loan_code' => 'SAL-TEST-002',
        'requester_name' => 'Usuario Activo',
        'requester_office' => 'Contabilidad',
        'commitment_form_ref' => 'PL-902',
        'loan_date' => today()->toDateString(),
        'due_date' => today()->addDays(5)->toDateString(),
        'registered_by' => $operator->id,
    ]);

    expect($overdueLoan->status)->toBe(LoanStatusEnum::OVERDUE)
        ->and($activeLoan->status)->toBe(LoanStatusEnum::ACTIVE)
        ->and(DocumentLoanResource::getNavigationBadge())->toBe('1');

    $this->actingAs($operator)
        ->get('/admin/document-loans')
        ->assertOk()
        ->assertSee('Salidas');

    Livewire::actingAs($operator)
        ->test(ListDocumentLoans::class)
        ->set('activeTab', 'overdue')
        ->assertCanSeeTableRecords([$overdueLoan])
        ->assertCanNotSeeTableRecords([$activeLoan]);
});

it('can create a loan from CreateDocumentLoan page and export PDF and Excel reports', function () {
    $operator = User::factory()->create();
    $document = createLoanableDocument();

    Livewire::actingAs($operator)
        ->test(CreateDocumentLoan::class)
        ->fillForm([
            'document_id' => $document->id,
            'requester_name' => 'Marta Rojas',
            'requester_office' => 'Planeación',
            'commitment_form_ref' => 'PL-500',
            'loan_date' => '2026-06-01',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $reportService = app(LoanReportService::class);
    $pdfResponse = $reportService->exportPdf(['office_id' => $document->office_id]);
    $excelResponse = $reportService->exportExcel(['office_id' => $document->office_id]);

    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and($excelResponse->headers->get('content-type'))->toContain('spreadsheetml.sheet');

    ob_start();
    $pdfResponse->sendContent();
    $pdfBytes = ob_get_clean();

    ob_start();
    $excelResponse->sendContent();
    $xlsxBytes = ob_get_clean();

    expect($pdfBytes)->toStartWith('%PDF-')
        ->and($xlsxBytes)->toStartWith('PK');
});
