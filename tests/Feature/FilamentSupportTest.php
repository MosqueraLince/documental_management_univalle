<?php

use App\Filament\Support\Actions\CommonActions;
use App\Filament\Support\Columns\CommonColumns;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;

it('creates consistent CommonActions for Filament v4', function () {
    $create = CommonActions::createHeaderAction('Registrar Documento');
    $edit = CommonActions::editRowAction();
    $delete = CommonActions::deleteRowAction();

    expect($create)->toBeInstanceOf(CreateAction::class)
        ->and($create->getLabel())->toBe('Registrar Documento')
        ->and($edit)->toBeInstanceOf(EditAction::class)
        ->and($edit->getLabel())->toBe('Editar')
        ->and($delete)->toBeInstanceOf(DeleteAction::class)
        ->and($delete->getLabel())->toBe('Eliminar');
});

it('creates consistent uppercase CommonColumns for Filament v4', function () {
    $badge = CommonColumns::badgeColumn('condition', 'Estado Físico');
    $date = CommonColumns::dateColumn('document_date', 'Fecha');
    $location = CommonColumns::topographicLocationColumn();

    expect($badge)->toBeInstanceOf(TextColumn::class)
        ->and($badge->getLabel())->toBe('ESTADO FÍSICO')
        ->and($date->getLabel())->toBe('FECHA')
        ->and($location->getLabel())->toBe('UBICACIÓN TOPOGRÁFICA');
});

it('registers the three navigation groups and 90/8/2 color palette on the admin panel', function () {
    $panel = Filament::getPanel('admin');
    $groups = collect($panel->getNavigationGroups())->map(fn ($group) => $group->getLabel())->all();

    expect($groups)->toBe([
        'Operación Diaria',
        'Estructura Física',
        'Configuración TRD',
    ])
        ->and($panel->getColors())->toHaveKeys(['primary', 'gray', 'success', 'danger', 'warning', 'info'])
        ->and($panel->hasSpaMode())->toBeTrue();
});
