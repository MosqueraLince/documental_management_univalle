<?php

namespace App\Services\Archive;

use App\Models\Box;
use App\Models\Folder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FolderService
{
    public function __construct(
        protected BelongingValidationService $belongingValidator,
    ) {}

    /**
     * RN-09 & RN-10: Create a folder (1..10) inside a box with optional manual date range.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function create(Box $box, array $data): Folder
    {
        return DB::transaction(function () use ($box, $data): Folder {
            $lockedBox = Box::query()->lockForUpdate()->findOrFail($box->id);

            $currentCount = $lockedBox->folders()->count();

            if ($currentCount >= Folder::MAX_FOLDERS_PER_BOX) {
                throw ValidationException::withMessages([
                    'folder_number' => "La caja {$lockedBox->code} ya alcanzó el máximo permitido de ".Folder::MAX_FOLDERS_PER_BOX.' carpetas.',
                ]);
            }

            $folderNumber = filled($data['folder_number'] ?? null)
                ? (int) $data['folder_number']
                : $lockedBox->nextAvailableFolderNumber();

            if ($folderNumber === null || $folderNumber < 1 || $folderNumber > Folder::MAX_FOLDERS_PER_BOX) {
                throw ValidationException::withMessages([
                    'folder_number' => 'El número de carpeta debe estar entre 1 y '.Folder::MAX_FOLDERS_PER_BOX.'.',
                ]);
            }

            if ($lockedBox->folders()->where('folder_number', $folderNumber)->exists()) {
                throw ValidationException::withMessages([
                    'folder_number' => "Ya existe la Carpeta {$folderNumber} en la caja {$lockedBox->code}.",
                ]);
            }

            $startDate = filled($data['start_date'] ?? null) ? $data['start_date'] : null;
            $endDate = filled($data['end_date'] ?? null) ? $data['end_date'] : null;

            $this->belongingValidator->validateDateRange($startDate, $endDate);

            return $lockedBox->folders()->create([
                'folder_number' => $folderNumber,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);
        });
    }

    /**
     * Update folder number (1..10) or manual date range (nullable to fall back to derived range).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Folder $folder, array $data): Folder
    {
        return DB::transaction(function () use ($folder, $data): Folder {
            $folderNumber = array_key_exists('folder_number', $data)
                ? (int) $data['folder_number']
                : $folder->folder_number;

            if ($folderNumber < 1 || $folderNumber > Folder::MAX_FOLDERS_PER_BOX) {
                throw ValidationException::withMessages([
                    'folder_number' => 'El número de carpeta debe estar entre 1 y '.Folder::MAX_FOLDERS_PER_BOX.'.',
                ]);
            }

            $duplicateExists = Folder::query()
                ->where('box_id', $folder->box_id)
                ->where('folder_number', $folderNumber)
                ->whereKeyNot($folder->id)
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'folder_number' => "Ya existe la Carpeta {$folderNumber} en esta caja.",
                ]);
            }

            $startDate = array_key_exists('start_date', $data)
                ? (filled($data['start_date']) ? $data['start_date'] : null)
                : $folder->start_date;

            $endDate = array_key_exists('end_date', $data)
                ? (filled($data['end_date']) ? $data['end_date'] : null)
                : $folder->end_date;

            $this->belongingValidator->validateDateRange($startDate, $endDate);

            $folder->update([
                'folder_number' => $folderNumber,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'notes' => array_key_exists('notes', $data)
                    ? (filled($data['notes']) ? trim((string) $data['notes']) : null)
                    : $folder->notes,
            ]);

            return $folder->fresh();
        });
    }

    /**
     * RN-09: Non-blocking warning when a document's extreme dates fall outside its folder's effective date range.
     */
    public function getDateMismatchWarning(?Folder $folder, mixed $startDate, mixed $endDate): ?string
    {
        if ($folder === null || blank($startDate) || blank($endDate)) {
            return null;
        }

        $folderStart = $folder->effectiveStartDate();
        $folderEnd = $folder->effectiveEndDate();

        if ($folderStart === null && $folderEnd === null) {
            return null;
        }

        $docStart = Carbon::parse($startDate)->startOfDay();
        $docEnd = Carbon::parse($endDate)->startOfDay();

        if ($docEnd->lt($docStart)) {
            return null;
        }

        $outsideStart = $folderStart !== null && $docStart->lt($folderStart->copy()->startOfDay());
        $outsideEnd = $folderEnd !== null && $docEnd->gt($folderEnd->copy()->startOfDay());

        if (! $outsideStart && ! $outsideEnd) {
            return null;
        }

        $docRange = $docStart->isSameDay($docEnd)
            ? $docStart->format('d/m/Y')
            : "{$docStart->format('d/m/Y')} – {$docEnd->format('d/m/Y')}";

        return "Advertencia: las fechas del documento ({$docRange}) salen del rango de la {$folder->label} ({$folder->effective_date_range_label}). Puedes guardar de todas formas o ajustar el rango de la carpeta.";
    }
}
