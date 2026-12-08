<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('connects to PostgreSQL 16', function () {
    $version = DB::selectOne('SELECT version() AS version')->version;

    expect($version)->toContain('PostgreSQL 16');
});

it('renders the Filament admin login page', function () {
    $this->get('/admin/login')
        ->assertOk();
});

it('allows an authenticated user to access the Filament panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk();
});
