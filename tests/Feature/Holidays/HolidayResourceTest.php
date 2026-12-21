<?php

use App\Models\Holiday;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HolidaySeeder;
use Database\Seeders\OperatorSeeder;

it('seeds the default operator and Colombian holidays idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $firstHolidayCount = Holiday::query()->count();

    $this->seed(OperatorSeeder::class);
    $this->seed(HolidaySeeder::class);

    expect(User::query()->whereIn('email', ['rocorqui@gmail.com', 'sandra.rocio.cortes@correounivalle.edu.co'])->count())->toBe(2)
        ->and($firstHolidayCount)->toBeGreaterThanOrEqual(50)
        ->and(Holiday::query()->count())->toBe($firstHolidayCount)
        ->and(Holiday::query()->whereDate('holiday_date', '2026-12-08')->exists())->toBeTrue();
});
