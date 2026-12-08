<?php

use App\Services\Loans\BusinessDayCalculator;
use Database\Seeders\HolidaySeeder;

it('skips weekends when adding 5 business days', function () {
    $calculator = app(BusinessDayCalculator::class);

    // Monday 2026-02-02 + 5 business days = Monday 2026-02-09
    $due = $calculator->addBusinessDays('2026-02-02', 5);
    expect($due->toDateString())->toBe('2026-02-09');
});

it('skips consecutive Colombian holidays like Semana Santa', function () {
    $this->seed(HolidaySeeder::class);
    $calculator = app(BusinessDayCalculator::class);

    // Monday 2026-03-30: Tue 31 (1), Wed Apr 1 (2), Thu Apr 2 (Holiday), Fri Apr 3 (Holiday),
    // Sat 4, Sun 5, Mon 6 (3), Tue 7 (4), Wed 8 (5) => 2026-04-08
    $due = $calculator->addBusinessDays('2026-03-30', 5);
    expect($due->toDateString())->toBe('2026-04-08');
});

it('handles year boundary transitions with New Year holiday', function () {
    $this->seed(HolidaySeeder::class);
    $calculator = app(BusinessDayCalculator::class);

    // Tuesday 2026-12-29: Wed 30 (1), Thu 31 (2), Fri Jan 1 2027 (Holiday),
    // Sat 2, Sun 3, Mon 4 (3), Tue 5 (4), Wed 6 (5) => 2027-01-06
    $due = $calculator->addBusinessDays('2026-12-29', 5);
    expect($due->toDateString())->toBe('2027-01-06');
});
