<?php

namespace App\Services\Loans;

use App\Models\Holiday;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Yasumi\Yasumi;

class BusinessDayCalculator
{
    /**
     * Add N Colombian business days (skipping Saturdays, Sundays, Yasumi official holidays, and custom DB holidays).
     */
    public function addBusinessDays(CarbonInterface|string $startDate, int $businessDays = 5): Carbon
    {
        $current = Carbon::parse($startDate)->startOfDay();

        if ($businessDays <= 0) {
            return $current;
        }

        $windowEnd = $current->copy()->addDays(($businessDays * 3) + 15);
        $holidayDates = $this->resolveHolidayDates($current, $windowEnd);

        $counted = 0;

        while ($counted < $businessDays) {
            $current->addDay();

            if ($current->isWeekend()) {
                continue;
            }

            if ($holidayDates->has($current->toDateString())) {
                continue;
            }

            $counted++;
        }

        return $current;
    }

    /**
     * Merge official Colombian holidays from Yasumi with any custom/institutional dates in the holidays table.
     *
     * @return Collection<string, int|string>
     */
    protected function resolveHolidayDates(Carbon $start, Carbon $end): Collection
    {
        $dates = collect();

        foreach (range($start->year, $end->year) as $year) {
            $provider = Yasumi::create('Colombia', $year, 'es_CO');

            foreach ($provider as $holiday) {
                $dates->put($holiday->format('Y-m-d'), $holiday->getName());
            }
        }

        $customDates = Holiday::query()
            ->whereBetween('holiday_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->pluck('name', 'holiday_date')
            ->mapWithKeys(fn (string $name, string $date): array => [
                Carbon::parse($date)->toDateString() => $name,
            ]);

        return $dates->merge($customDates);
    }
}
