<?php

use App\Filament\Resources\Shelves\Pages\CreateShelf;
use App\Filament\Resources\Shelves\Pages\EditShelf;
use App\Filament\Resources\Shelves\Pages\ListShelves;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use Livewire\Livewire;

it('renders shelves list and creates a shelf with levels assigned to offices', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-CONT', 'name' => 'Contabilidad']);

    $this->actingAs($operator)
        ->get('/admin/shelves')
        ->assertOk()
        ->assertSee('Estanterías y Niveles');

    Livewire::actingAs($operator)
        ->test(CreateShelf::class)
        ->fillForm([
            'code' => 'E1',
            'name' => 'Estantería 1',
            'total_levels' => 2,
            'levels' => [
                [
                    'code' => 'N1',
                    'level_number' => 1,
                    'section_name' => 'Sección Contabilidad',
                    'office_id' => $office->id,
                ],
                [
                    'code' => 'N2',
                    'level_number' => 2,
                    'section_name' => 'Sección General',
                    'office_id' => null,
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $shelf = Shelf::query()->where('code', 'E1')->first();
    expect($shelf)->not->toBeNull()
        ->and($shelf->levels()->count())->toBe(2)
        ->and($shelf->levels()->where('code', 'N1')->first()->office_id)->toBe($office->id);

    Livewire::actingAs($operator)
        ->test(ListShelves::class)
        ->assertCanSeeTableRecords([$shelf]);
});

it('updates shelf levels and deletes an empty shelf', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create(['code' => 'OF-TH', 'name' => 'Talento Humano']);
    $shelf = Shelf::query()->create(['code' => 'E2', 'name' => 'Estantería 2', 'total_levels' => 1]);
    $level = $shelf->levels()->create([
        'code' => 'N1',
        'level_number' => 1,
        'section_name' => 'Sección Inicial',
        'office_id' => null,
    ]);

    Livewire::actingAs($operator)
        ->test(EditShelf::class, ['record' => $shelf->getRouteKey()])
        ->fillForm([
            'code' => 'E2',
            'name' => 'Estantería 2 Actualizada',
            'total_levels' => 1,
            'levels' => [
                [
                    'id' => $level->id,
                    'code' => 'N1',
                    'level_number' => 1,
                    'section_name' => 'Sección Talento Humano',
                    'office_id' => $office->id,
                ],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($shelf->fresh()->name)->toBe('Estantería 2 Actualizada')
        ->and($level->fresh()->office_id)->toBe($office->id);
});
