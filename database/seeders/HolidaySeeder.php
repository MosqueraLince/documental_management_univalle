<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;
use Yasumi\Yasumi;

class HolidaySeeder extends Seeder
{
    /**
     * Seed official Colombian public holidays via azuyalabs/yasumi.
     */
    public function run(): void
    {
        $currentYear = now()->year;

        foreach (range($currentYear - 1, $currentYear + 1) as $year) {
            $provider = Yasumi::create('Colombia', $year, 'es_CO');

            foreach ($provider as $holiday) {
                Holiday::query()->updateOrCreate(
                    ['holiday_date' => $holiday->format('Y-m-d')],
                    ['name' => $holiday->getName()],
                );
            }
        }
    }
}
