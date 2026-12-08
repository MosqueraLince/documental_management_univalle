<?php

namespace App\Services\Archive;

use App\Models\Shelf;
use App\Models\ShelfLevel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShelfService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Shelf
    {
        return DB::transaction(function () use ($data): Shelf {
            $levels = $data['levels'] ?? [];
            unset($data['levels']);

            $shelf = Shelf::query()->create($data);

            foreach ($levels as $index => $levelData) {
                $shelf->levels()->create([
                    'code' => $levelData['code'],
                    'section_name' => $levelData['section_name'],
                    'level_number' => $levelData['level_number'] ?? ($index + 1),
                    'office_id' => $levelData['office_id'] ?? null,
                ]);
            }

            return $shelf->load('levels.office');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Shelf $shelf, array $data): Shelf
    {
        return DB::transaction(function () use ($shelf, $data): Shelf {
            $levels = $data['levels'] ?? [];
            unset($data['levels']);

            $shelf->update($data);

            $existingLevels = $shelf->levels()->get()->keyBy('id');
            $incomingIds = collect($levels)->pluck('id')->filter()->map(fn ($id): int => (int) $id)->all();

            // Check levels being removed
            foreach ($existingLevels as $existingLevel) {
                if (! in_array($existingLevel->id, $incomingIds, true)) {
                    if ($existingLevel->hasAssignedItems()) {
                        throw ValidationException::withMessages([
                            'levels' => "No es posible eliminar el nivel {$existingLevel->code} ({$existingLevel->section_name}) porque contiene cajas o documentos asignados.",
                        ]);
                    }

                    $existingLevel->delete();
                }
            }

            // Update or create levels
            foreach ($levels as $index => $levelData) {
                $levelId = isset($levelData['id']) ? (int) $levelData['id'] : null;
                $newOfficeId = isset($levelData['office_id']) && $levelData['office_id'] !== '' ? (int) $levelData['office_id'] : null;

                if ($levelId && $existingLevels->has($levelId)) {
                    /** @var ShelfLevel $existing */
                    $existing = $existingLevels->get($levelId);

                    if ($existing->hasAssignedItems() && $existing->office_id !== $newOfficeId) {
                        throw ValidationException::withMessages([
                            'levels' => "No es posible cambiar la oficina del nivel {$existing->code} ({$existing->section_name}) porque ya contiene cajas o documentos asignados. Reubícalos primero.",
                        ]);
                    }

                    $existing->update([
                        'code' => $levelData['code'],
                        'section_name' => $levelData['section_name'],
                        'level_number' => $levelData['level_number'] ?? ($index + 1),
                        'office_id' => $newOfficeId,
                    ]);
                } else {
                    $shelf->levels()->create([
                        'code' => $levelData['code'],
                        'section_name' => $levelData['section_name'],
                        'level_number' => $levelData['level_number'] ?? ($index + 1),
                        'office_id' => $newOfficeId,
                    ]);
                }
            }

            return $shelf->fresh(['levels.office']);
        });
    }

    /**
     * @throws ValidationException
     */
    public function delete(Shelf $shelf): void
    {
        DB::transaction(function () use ($shelf): void {
            $shelf->loadMissing('levels');

            if ($shelf->hasAssignedItems()) {
                throw ValidationException::withMessages([
                    'shelf' => "No es posible eliminar la estantería {$shelf->code} porque tiene niveles con cajas o documentos asignados.",
                ]);
            }

            $shelf->levels()->delete();
            $shelf->delete();
        });
    }
}
