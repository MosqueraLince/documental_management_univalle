<?php

namespace Database\Seeders;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentLoan;
use App\Models\DocumentType;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use App\Services\Archive\DocumentCatalogService;
use Illuminate\Database\Seeder;

class SampleArchiveSeeder extends Seeder
{
    /**
     * Seed realistic archive data (~400 documents across 5 shelves and 5 offices) for performance and demo verification.
     */
    public function run(): void
    {
        $this->call([
            OperatorSeeder::class,
            HolidaySeeder::class,
        ]);

        $operator = User::query()->where('email', 'operario@archivo.univalle.edu.co')->firstOrFail();

        $officesData = [
            ['code' => 'OF-TH', 'name' => 'Talento Humano'],
            ['code' => 'OF-CONT', 'name' => 'Contabilidad y Tesorería'],
            ['code' => 'OF-ACAD', 'name' => 'Coordinación Académica'],
            ['code' => 'OF-JUR', 'name' => 'Oficina Jurídica'],
            ['code' => 'OF-PLAN', 'name' => 'Planeación y Desarrollo'],
        ];

        $offices = collect($officesData)->map(
            fn (array $data): Office => Office::query()->firstOrCreate(['code' => $data['code']], $data)
        );

        $seriesNames = [
            'Contratos de Prestación de Servicios',
            'Comprobantes de Egreso e Ingreso',
            'Hojas de Vida y Seguridad Social',
            'Nóminas de Pago Mensual',
            'Contenidos Programáticos',
        ];

        $docTypes = collect();
        foreach ($offices as $index => $office) {
            foreach ([0, 1] as $offset) {
                $series = $seriesNames[($index + $offset) % count($seriesNames)];
                $trdCode = sprintf('TRD-%02d-%02d', $index + 1, $offset + 1);
                $docTypes->push(DocumentType::query()->firstOrCreate(
                    ['office_id' => $office->id, 'trd_code' => $trdCode],
                    ['name' => $series, 'retention_years' => 15],
                ));
            }
        }

        $levels = collect();
        foreach (range(1, 5) as $s) {
            $shelf = Shelf::query()->firstOrCreate(
                ['code' => "E{$s}"],
                ['name' => "Estantería {$s}", 'total_levels' => 5],
            );

            foreach (range(1, 5) as $l) {
                $office = $offices[($s + $l) % $offices->count()];
                $levels->push($shelf->levels()->firstOrCreate(
                    ['code' => "N{$l}"],
                    [
                        'level_number' => $l,
                        'section_name' => "Sección {$office->name}",
                        'office_id' => $office->id,
                    ],
                ));
            }
        }

        $boxes = collect();
        $boxIndex = 1;
        foreach ($docTypes as $docType) {
            $compatibleLevel = $levels->firstWhere('office_id', $docType->office_id);
            foreach ([1, 2] as $copy) {
                $code = sprintf('C-%02d', $boxIndex++);
                $boxes->push(Box::query()->firstOrCreate(
                    ['code' => $code],
                    [
                        'label' => "{$docType->name} ({$copy})",
                        'office_id' => $docType->office_id,
                        'document_type_id' => $docType->id,
                        'shelf_level_id' => $compatibleLevel->id,
                    ],
                ));
            }
        }

        $catalogService = app(DocumentCatalogService::class);
        $names = ['María González', 'Carlos Rodríguez', 'Ana Martínez', 'José Hernández', 'Laura Sánchez', 'Pedro Ramírez'];

        $existingCount = Document::query()->count();
        for ($i = $existingCount + 1; $i <= 400; $i++) {
            $box = $boxes[$i % $boxes->count()];
            $isLoose = ($i % 8 === 0);
            $person = $names[$i % count($names)];

            $catalogService->create([
                'office_id' => $box->office_id,
                'document_type_id' => $box->document_type_id,
                'storage_mode' => $isLoose ? 'loose' : 'box',
                'box_id' => $isLoose ? null : $box->id,
                'shelf_level_id' => $isLoose ? $box->shelf_level_id : null,
                'folder_label' => $isLoose ? null : 'Carpeta '.(($i % 4) + 1),
                'title' => "{$box->documentType->name} — {$person} #{$i}",
                'document_date' => now()->subDays($i % 365)->toDateString(),
                'condition' => ($i % 25 === 0) ? DocumentConditionEnum::DAMAGED->value : DocumentConditionEnum::GOOD->value,
            ]);
        }

        // Seed sample loans across statuses if none exist
        if (DocumentLoan::query()->count() === 0) {
            $docs = Document::query()->where('availability', DocumentAvailabilityEnum::IN_ARCHIVE)->limit(8)->get();
            foreach ($docs as $idx => $doc) {
                $isOverdue = $idx < 2;
                $isClosed = $idx >= 6;

                DocumentLoan::query()->create([
                    'document_id' => $doc->id,
                    'loan_code' => sprintf('SAL-DEMO-%03d', $idx + 1),
                    'requester_name' => $names[$idx % count($names)],
                    'requester_office' => 'Vicerrectoría Administrativa',
                    'commitment_form_ref' => sprintf('PL-2026-%03d', $idx + 1),
                    'loan_date' => $isOverdue ? today()->subDays(10)->toDateString() : today()->toDateString(),
                    'due_date' => $isOverdue ? today()->subDays(2)->toDateString() : today()->addDays(5)->toDateString(),
                    'returned_at' => $isClosed ? now() : null,
                    'certified_copy_delivered' => $isClosed,
                    'registered_by' => $operator->id,
                    'closed_by' => $isClosed ? $operator->id : null,
                ]);

                if (! $isClosed) {
                    $doc->update(['availability' => DocumentAvailabilityEnum::ON_LOAN]);
                }
            }
        }
    }
}
