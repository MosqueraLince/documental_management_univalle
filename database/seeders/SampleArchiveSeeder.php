<?php

namespace Database\Seeders;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Models\Box;
use App\Models\Document;
use App\Models\DocumentLoan;
use App\Models\DocumentType;
use App\Models\Folder;
use App\Models\Office;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleArchiveSeeder extends Seeder
{
    /**
     * Seed realistic archive data (~400 documents across 5 shelves, 5 offices, and 5 unique TRD types) idempotently.
     */
    public function run(): void
    {
        $this->call([
            OperatorSeeder::class,
            HolidaySeeder::class,
        ]);

        $operator = User::query()->firstOrFail();

        $officesData = [
            ['code' => 'OF-TH', 'name' => 'Talento Humano'],
            ['code' => 'OF-CONT', 'name' => 'Contabilidad y Tesorería'],
            ['code' => 'OF-ACAD', 'name' => 'Coordinación Académica'],
            ['code' => 'OF-JUR', 'name' => 'Oficina Jurídica'],
            ['code' => 'OF-PLAN', 'name' => 'Planeación y Desarrollo'],
        ];

        $offices = collect($officesData)->map(
            fn (array $data): Office => Office::query()->updateOrCreate(
                ['code' => $data['code']],
                ['name' => $data['name'], 'is_active' => true],
            )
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
            $docType = DocumentType::query()->updateOrCreate(
                ['trd_code' => $item['trd_code']],
                ['name' => $item['name'], 'retention_years' => 15, 'is_active' => true],
            );

            $officeIds = collect($item['office_codes'])
                ->map(fn (string $code): int => $officesByCode[$code]->id)
                ->all();

            $docType->offices()->syncWithoutDetaching($officeIds);
            $docTypes->push($docType->load('offices'));
        }

        $levels = collect();
        foreach (range(1, 5) as $s) {
            $shelf = Shelf::query()->updateOrCreate(
                ['code' => "E{$s}"],
                ['name' => "Estantería {$s}", 'total_levels' => 5],
            );

            foreach (range(1, 5) as $l) {
                $office = $offices[($s + $l) % $offices->count()];
                $levels->push($shelf->levels()->updateOrCreate(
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
                $boxes->push(Box::query()->updateOrCreate(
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

        $foldersByBox = [];
        foreach ($boxes as $box) {
            $foldersByBox[$box->id] = collect(range(1, 4))->map(
                fn (int $num): Folder => Folder::query()->updateOrCreate(
                    ['box_id' => $box->id, 'folder_number' => $num],
                    [
                        'start_date' => $num === 1 ? now()->subYear()->startOfYear()->toDateString() : null,
                        'end_date' => $num === 1 ? now()->subYear()->endOfYear()->toDateString() : null,
                    ],
                )
            );
        }

        $names = ['María González', 'Carlos Rodríguez', 'Ana Martínez', 'José Hernández', 'Laura Sánchez', 'Pedro Ramírez'];

        for ($i = 1; $i <= 400; $i++) {
            $box = $boxes[$i % $boxes->count()];
            $isLoose = ($i % 8 === 0);
            $person = $names[$i % count($names)];
            $docCode = sprintf('DOC-DEMO-%04d', $i);
            $folder = $isLoose ? null : $foldersByBox[$box->id][$i % 4];
            $startDate = now()->subDays(($i % 365) + 30);
            $endDate = $startDate->copy()->addDays(($i % 4) * 15);

            Document::query()->updateOrCreate(
                ['code' => $docCode],
                [
                    'office_id' => $box->office_id,
                    'document_type_id' => $box->document_type_id,
                    'box_id' => $isLoose ? null : $box->id,
                    'folder_id' => $folder?->id,
                    'shelf_level_id' => $isLoose ? $box->shelf_level_id : null,
                    'title' => "{$box->documentType->name} — {$person} #{$i}",
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'condition' => ($i % 25 === 0) ? DocumentConditionEnum::DAMAGED : DocumentConditionEnum::GOOD,
                    'availability' => DocumentAvailabilityEnum::IN_ARCHIVE,
                ],
            );
        }

        $docs = Document::query()->orderBy('id')->limit(8)->get();
        foreach ($docs as $idx => $doc) {
            $isOverdue = $idx < 2;
            $isClosed = $idx >= 6;
            $loanCode = sprintf('SAL-DEMO-%03d', $idx + 1);

            DocumentLoan::query()->updateOrCreate(
                ['loan_code' => $loanCode],
                [
                    'document_id' => $doc->id,
                    'requester_name' => $names[$idx % count($names)],
                    'requester_office' => 'Vicerrectoría Administrativa',
                    'commitment_form_ref' => sprintf('PL-2026-%03d', $idx + 1),
                    'loan_date' => $isOverdue ? today()->subDays(10)->toDateString() : today()->toDateString(),
                    'due_date' => $isOverdue ? today()->subDays(2)->toDateString() : today()->addDays(5)->toDateString(),
                    'returned_at' => $isClosed ? now() : null,
                    'certified_copy_delivered' => $isClosed,
                    'registered_by' => $operator->id,
                    'closed_by' => $isClosed ? $operator->id : null,
                ],
            );

            $doc->update([
                'availability' => $isClosed ? DocumentAvailabilityEnum::IN_ARCHIVE : DocumentAvailabilityEnum::ON_LOAN,
            ]);
        }
    }
}
