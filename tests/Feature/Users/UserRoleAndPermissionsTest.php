<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentLoan;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use Filament\Actions\CreateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('allows admin to create and manage monitor/assistant users with granular permissions (HU-5.1)', function () {
    $admin = User::factory()->create([
        'role' => UserRoleEnum::ADMIN,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertSee('Usuarios');

    Livewire::actingAs($admin)
        ->test(ManageUsers::class)
        ->callAction(CreateAction::class, data: [
            'name' => 'Monitor Archivo',
            'email' => 'monitor@univalle.edu.co',
            'password' => 'monitor123',
            'role' => UserRoleEnum::ASSISTANT->value,
            'is_active' => true,
            'permissions' => [
                PermissionEnum::DOCUMENTS_MANAGE->value,
                PermissionEnum::LOANS_MANAGE->value,
            ],
        ])
        ->assertHasNoActionErrors();

    $monitor = User::query()->where('email', 'monitor@univalle.edu.co')->first();

    expect($monitor)->not->toBeNull()
        ->and($monitor->isAdmin())->toBeFalse()
        ->and($monitor->hasPermission(PermissionEnum::DOCUMENTS_MANAGE))->toBeTrue()
        ->and($monitor->hasPermission(PermissionEnum::LOANS_MANAGE))->toBeTrue()
        ->and($monitor->hasPermission(PermissionEnum::CATALOGS_MANAGE))->toBeFalse()
        ->and($monitor->hasPermission(PermissionEnum::DOCUMENTS_RELOCATE))->toBeFalse();
});

it('blocks monitor/assistant from accessing Users module and enforces Policies by permission (HU-5.2)', function () {
    $monitor = User::factory()->create([
        'role' => UserRoleEnum::ASSISTANT,
        'is_active' => true,
        'permissions' => [
            PermissionEnum::DOCUMENTS_MANAGE->value,
        ],
    ]);

    $this->actingAs($monitor)
        ->get('/admin/users')
        ->assertForbidden();

    $this->actingAs($monitor)
        ->get('/admin/documents')
        ->assertOk();

    expect($monitor->can('create', Document::class))->toBeTrue()
        ->and($monitor->can('create', DocumentLoan::class))->toBeFalse()
        ->and($monitor->can('create', Box::class))->toBeFalse()
        ->and($monitor->can('create', Shelf::class))->toBeFalse()
        ->and($monitor->can('create', Office::class))->toBeFalse()
        ->and($monitor->can('create', DocumentType::class))->toBeFalse();
});

it('blocks inactive users from accessing the admin panel', function () {
    $inactive = User::factory()->create([
        'role' => UserRoleEnum::ASSISTANT,
        'is_active' => false,
        'permissions' => [PermissionEnum::DOCUMENTS_MANAGE->value],
    ]);

    $this->actingAs($inactive)
        ->get('/admin')
        ->assertForbidden();

    expect($inactive->hasPermission(PermissionEnum::DOCUMENTS_MANAGE))->toBeFalse();
});
