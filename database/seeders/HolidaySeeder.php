<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Seed official Colombian public holidays (2025-2027) for 5-business-day calculations.
     */
    public function run(): void
    {
        $holidays = [
            // 2025
            ['holiday_date' => '2025-01-01', 'name' => 'Año Nuevo'],
            ['holiday_date' => '2025-01-06', 'name' => 'Día de los Reyes Magos'],
            ['holiday_date' => '2025-03-24', 'name' => 'Día de San José'],
            ['holiday_date' => '2025-04-17', 'name' => 'Jueves Santo'],
            ['holiday_date' => '2025-04-18', 'name' => 'Viernes Santo'],
            ['holiday_date' => '2025-05-01', 'name' => 'Día del Trabajo'],
            ['holiday_date' => '2025-06-02', 'name' => 'Día de la Ascensión'],
            ['holiday_date' => '2025-06-23', 'name' => 'Corpus Christi'],
            ['holiday_date' => '2025-06-30', 'name' => 'Sagrado Corazón / San Pedro y San Pablo'],
            ['holiday_date' => '2025-07-20', 'name' => 'Día de la Independencia'],
            ['holiday_date' => '2025-08-07', 'name' => 'Batalla de Boyacá'],
            ['holiday_date' => '2025-08-18', 'name' => 'La Asunción de la Virgen'],
            ['holiday_date' => '2025-10-13', 'name' => 'Día de la Raza'],
            ['holiday_date' => '2025-11-03', 'name' => 'Todos los Santos'],
            ['holiday_date' => '2025-11-17', 'name' => 'Independencia de Cartagena'],
            ['holiday_date' => '2025-12-08', 'name' => 'Inmaculada Concepción'],
            ['holiday_date' => '2025-12-25', 'name' => 'Navidad'],

            // 2026
            ['holiday_date' => '2026-01-01', 'name' => 'Año Nuevo'],
            ['holiday_date' => '2026-01-12', 'name' => 'Día de los Reyes Magos'],
            ['holiday_date' => '2026-03-23', 'name' => 'Día de San José'],
            ['holiday_date' => '2026-04-02', 'name' => 'Jueves Santo'],
            ['holiday_date' => '2026-04-03', 'name' => 'Viernes Santo'],
            ['holiday_date' => '2026-05-01', 'name' => 'Día del Trabajo'],
            ['holiday_date' => '2026-05-18', 'name' => 'Día de la Ascensión'],
            ['holiday_date' => '2026-06-08', 'name' => 'Corpus Christi'],
            ['holiday_date' => '2026-06-15', 'name' => 'Sagrado Corazón de Jesús'],
            ['holiday_date' => '2026-06-29', 'name' => 'San Pedro y San Pablo'],
            ['holiday_date' => '2026-07-20', 'name' => 'Día de la Independencia'],
            ['holiday_date' => '2026-08-07', 'name' => 'Batalla de Boyacá'],
            ['holiday_date' => '2026-08-17', 'name' => 'La Asunción de la Virgen'],
            ['holiday_date' => '2026-10-12', 'name' => 'Día de la Raza'],
            ['holiday_date' => '2026-11-02', 'name' => 'Todos los Santos'],
            ['holiday_date' => '2026-11-16', 'name' => 'Independencia de Cartagena'],
            ['holiday_date' => '2026-12-08', 'name' => 'Inmaculada Concepción'],
            ['holiday_date' => '2026-12-25', 'name' => 'Navidad'],

            // 2027
            ['holiday_date' => '2027-01-01', 'name' => 'Año Nuevo'],
            ['holiday_date' => '2027-01-11', 'name' => 'Día de los Reyes Magos'],
            ['holiday_date' => '2027-03-22', 'name' => 'Día de San José'],
            ['holiday_date' => '2027-03-25', 'name' => 'Jueves Santo'],
            ['holiday_date' => '2027-03-26', 'name' => 'Viernes Santo'],
            ['holiday_date' => '2027-05-01', 'name' => 'Día del Trabajo'],
            ['holiday_date' => '2027-05-10', 'name' => 'Día de la Ascensión'],
            ['holiday_date' => '2027-05-31', 'name' => 'Corpus Christi'],
            ['holiday_date' => '2027-06-07', 'name' => 'Sagrado Corazón de Jesús'],
            ['holiday_date' => '2027-07-05', 'name' => 'San Pedro y San Pablo'],
            ['holiday_date' => '2027-07-20', 'name' => 'Día de la Independencia'],
            ['holiday_date' => '2027-08-07', 'name' => 'Batalla de Boyacá'],
            ['holiday_date' => '2027-08-16', 'name' => 'La Asunción de la Virgen'],
            ['holiday_date' => '2027-10-18', 'name' => 'Día de la Raza'],
            ['holiday_date' => '2027-11-01', 'name' => 'Todos los Santos'],
            ['holiday_date' => '2027-11-15', 'name' => 'Independencia de Cartagena'],
            ['holiday_date' => '2027-12-08', 'name' => 'Inmaculada Concepción'],
            ['holiday_date' => '2027-12-25', 'name' => 'Navidad'],
        ];

        foreach ($holidays as $holiday) {
            Holiday::query()->updateOrCreate(
                ['holiday_date' => $holiday['holiday_date']],
                ['name' => $holiday['name']],
            );
        }
    }
}
