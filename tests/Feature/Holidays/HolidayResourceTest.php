<?php

use App\Filament\Resources\Holidays\Pages\ManageHolidays;
use App\Models\Holiday;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HolidaySeeder;
use Database\Seeders\OperatorSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Livewire\Livewire;

it('seeds the default operator and Colombian holidays idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $firstHolidayCount = Holiday::query()->count();

    $this->seed(OperatorSeeder::class);
    $this->seed(HolidaySeeder::class);

    expect(User::query()->where('email', 'operario@archivo.univalle.edu.co')->count())->toBe(1)
        ->and($firstHolidayCount)->toBeGreaterThanOrEqual(50)
        ->and(Holiday::query()->count())->toBe($firstHolidayCount)
        ->and(Holiday::query()->whereDate('holiday_date', '2026-12-08')->exists())->toBeTrue();
});

it('renders the holidays management page and lists records', function () {
    $operator = User::factory()->create();
    $holiday = Holiday::query()->create([
        'holiday_date' => '2026-07-20',
        'name' => 'Día de la Independencia',
    ]);

    $this->actingAs($operator)
        ->get('/admin/holidays')
        ->assertOk()
        ->assertSee('Días no Hábiles y Festivos');

    Livewire::actingAs($operator)
        ->test(ManageHolidays::class)
        ->assertCanSeeTableRecords([$holiday])
        ->assertTableColumnExists('holiday_date')
        ->assertTableColumnExists('name');
});

it('can create, edit, and delete a holiday from ManageHolidays', function () {
    $operator = User::factory()->create();

    Livewire::actingAs($operator)
        ->test(ManageHolidays::class)
        ->callAction(CreateAction::class, data: [
            'holiday_date' => '2028-01-01',
            'name' => 'Año Nuevo 2028',
        ])
        ->assertHasNoActionErrors();

    $holiday = Holiday::query()->whereDate('holiday_date', '2028-01-01')->first();
    expect($holiday)->not->toBeNull()
        ->and($holiday->name)->toBe('Año Nuevo 2028');

    Livewire::actingAs($operator)
        ->test(ManageHolidays::class)
        ->callTableAction(EditAction::class, $holiday, data: [
            'holiday_date' => '2028-01-01',
            'name' => 'Año Nuevo Actualizado',
        ])
        ->assertHasNoTableActionErrors();

    expect($holiday->fresh()->name)->toBe('Año Nuevo Actualizado');

    Livewire::actingAs($operator)
        ->test(ManageHolidays::class)
        ->callTableAction(DeleteAction::class, $holiday)
        ->assertHasNoTableActionErrors();

    expect(Holiday::query()->find($holiday->id))->toBeNull();
});

it('prevents creating duplicate holiday dates', function () {
    $operator = User::factory()->create();
    Holiday::query()->create([
        'holiday_date' => '2026-12-25',
        'name' => 'Navidad',
    ]);

    Livewire::actingAs($operator)
        ->test(ManageHolidays::class)
        ->callAction(CreateAction::class, data: [
            'holiday_date' => '2026-12-25',
            'name' => 'Navidad Duplicada',
        ])
        ->assertHasActionErrors(['holiday_date' => 'unique']);
});
