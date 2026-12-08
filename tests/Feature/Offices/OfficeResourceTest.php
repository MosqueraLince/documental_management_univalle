<?php

use App\Filament\Resources\Offices\Pages\ManageOffices;
use App\Models\Office;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Livewire\Livewire;

it('renders the offices management page and lists offices', function () {
    $operator = User::factory()->create();
    $office = Office::query()->create([
        'code' => 'OF-CONT',
        'name' => 'Contabilidad y Tesorería',
        'is_active' => true,
    ]);

    $this->actingAs($operator)
        ->get('/admin/offices')
        ->assertOk()
        ->assertSee('Oficinas Productoras');

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->assertCanSeeTableRecords([$office])
        ->assertTableColumnExists('code')
        ->assertTableColumnExists('name');
});

it('creates, updates, and deletes an office without dependencies', function () {
    $operator = User::factory()->create();

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->callAction(CreateAction::class, data: [
            'code' => 'OF-TH',
            'name' => 'Talento Humano',
            'description' => 'Hojas de vida y nómina',
            'is_active' => true,
        ])
        ->assertHasNoActionErrors();

    $office = Office::query()->where('code', 'OF-TH')->first();
    expect($office)->not->toBeNull()
        ->and($office->name)->toBe('Talento Humano');

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->callTableAction(EditAction::class, $office, data: [
            'code' => 'OF-TH',
            'name' => 'Talento Humano y Bienestar',
            'description' => 'Actualizada',
            'is_active' => true,
        ])
        ->assertHasNoTableActionErrors();

    expect($office->fresh()->name)->toBe('Talento Humano y Bienestar');

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->callTableAction(DeleteAction::class, $office)
        ->assertHasNoTableActionErrors();

    expect(Office::query()->find($office->id))->toBeNull();
});

it('rejects duplicate office code or name', function () {
    $operator = User::factory()->create();
    Office::query()->create([
        'code' => 'OF-ACAD',
        'name' => 'Coordinación Académica',
        'is_active' => true,
    ]);

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->callAction(CreateAction::class, data: [
            'code' => 'OF-ACAD',
            'name' => 'Otra Oficina',
            'is_active' => true,
        ])
        ->assertHasActionErrors(['code' => 'unique']);

    Livewire::actingAs($operator)
        ->test(ManageOffices::class)
        ->callAction(CreateAction::class, data: [
            'code' => 'OF-OTRA',
            'name' => 'Coordinación Académica',
            'is_active' => true,
        ])
        ->assertHasActionErrors(['name' => 'unique']);
});
