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
            ['email' => 'rocorqui@gmail.com'],
            [
                'name' => 'SANDRA ROCIO CORTES QUIÑONEZ',
                'password' => Hash::make('promo2025'),
                'email_verified_at' => now(),
            ],
        );
        User::query()->firstOrCreate(
            ['email' => 'sandra.rocio.cortes@correounivalle.edu.co'],
            [
                'name' => 'SANDRA ROCIO CORTES QUIÑONEZ',
                'password' => Hash::make('promo2025'),
                'email_verified_at' => now(),
            ],
        );
    }
}
