<?php

use App\Filament\Widgets\ArchiveStatsOverview;
use App\Filament\Widgets\UrgentLoansTableWidget;
use App\Models\Document;
use App\Models\User;
use Database\Seeders\SampleArchiveSeeder;
use Livewire\Livewire;

it('renders the minimal dashboard with operational widgets and all admin routes', function () {
    $operator = User::factory()->create();

    $this->actingAs($operator)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Escritorio Operativo')
        ->assertSee('Ir al buscador')
        ->assertSee('Nueva salida')
        ->assertSeeLivewire(ArchiveStatsOverview::class)
        ->assertSeeLivewire(UrgentLoansTableWidget::class);

    $this->actingAs($operator)
        ->get('/admin/profile')
        ->assertOk();

    Livewire::actingAs($operator)
        ->test(ArchiveStatsOverview::class)
        ->assertOk()
        ->assertSee('Total documentos')
        ->assertSee('Salidas activas')
        ->assertSee('Trámites vencidos');

    Livewire::actingAs($operator)
        ->test(UrgentLoansTableWidget::class)
        ->assertOk();

    foreach ([
        '/admin/documents',
        '/admin/document-loans',
        '/admin/boxes',
        '/admin/shelves',
        '/admin/offices',
        '/admin/document-types',
        '/admin/holidays',
    ] as $route) {
        $this->actingAs($operator)->get($route)->assertOk();
    }
});

it('performs fast hybrid PostgreSQL search across 400 seeded documents', function () {
    $this->seed(SampleArchiveSeeder::class);

    expect(Document::query()->count())->toBe(400);

    $start = microtime(true);
    $results = Document::query()
        ->with(['office', 'documentType', 'box.shelfLevel.shelf', 'shelfLevel.shelf'])
        ->searchByQuery('gonzales nomina')
        ->limit(25)
        ->get();
    $elapsedMs = (microtime(true) - $start) * 1000;

    expect($results)->not->toBeEmpty()
        ->and($elapsedMs)->toBeLessThan(500);
});
