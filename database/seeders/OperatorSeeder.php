<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OperatorSeeder extends Seeder
{
    /**
     * Seed the default archive operator account.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'operario@archivo.univalle.edu.co'],
            [
                'name' => 'Operario Archivo Histórico',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );
    }
}
