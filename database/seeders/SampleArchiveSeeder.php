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
     * Seed realistic archive data (~400 documents across 5 shelves, 5 offices, and 5 unique TRD types).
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

        $seriesCatalog = [
            ['trd_code' => 'TRD-01', 'name' => 'Contratos de Prestación de Servicios', 'office_codes' => ['OF-TH', 'OF-JUR', 'OF-PLAN']],
            ['trd_code' => 'TRD-02', 'name' => 'Comprobantes de Egreso e Ingreso', 'office_codes' => ['OF-CONT', 'OF-PLAN']],
            ['trd_code' => 'TRD-03', 'name' => 'Hojas de Vida y Seguridad Social', 'office_codes' => ['OF-TH', 'OF-CONT']],
            ['trd_code' => 'TRD-04', 'name' => 'Nóminas de Pago Mensual', 'office_codes' => ['OF-TH', 'OF-CONT', 'OF-JUR']],
            ['trd_code' => 'TRD-05', 'name' => 'Contenidos Programáticos', 'office_codes' => ['OF-ACAD', 'OF-PLAN']],
        ];

        $officesByCode = $offices->keyBy('code');
        $docTypes = collect();

        foreach ($seriesCatalog as $item) {
            $docType = DocumentType::query()->firstOrCreate(
                ['trd_code' => $item['trd_code']],
                ['name' => $item['name'], 'retention_years' => 15],
            );

            $officeIds = collect($item['office_codes'])
                ->map(fn (string $code): int => $officesByCode[$code]->id)
                ->all();

            $docType->offices()->syncWithoutDetaching($officeIds);
            $docTypes->push($docType->load('offices'));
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
            foreach ($docType->offices as $office) {
                $compatibleLevel = $levels->firstWhere('office_id', $office->id);
                $code = sprintf('C-%02d', $boxIndex++);
                $boxes->push(Box::query()->firstOrCreate(
                    ['code' => $code],
                    [
                        'label' => "{$docType->name} — {$office->code}",
                        'office_id' => $office->id,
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
                'folder_number' => $isLoose ? null : (($i % 4) + 1),
                'title' => "{$box->documentType->name} — {$person} #{$i}",
                'document_date' => now()->subDays($i % 365)->toDateString(),
                'condition' => ($i % 25 === 0) ? DocumentConditionEnum::DAMAGED->value : DocumentConditionEnum::GOOD->value,
            ]);
        }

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
