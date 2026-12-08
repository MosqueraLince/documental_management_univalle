<?php

namespace App\Filament\Resources\DocumentLoans\Pages;

use App\Filament\Resources\DocumentLoans\DocumentLoanResource;
use App\Services\Loans\DocumentLoanService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class CreateDocumentLoan extends CreateRecord
{
    protected static string $resource = DocumentLoanResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Registrar Salida Física';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Respalda la salida con la planilla de compromiso y calcula automáticamente el plazo de 5 días hábiles.';
    }

    protected function handleRecordCreation(array $data): Model
    {
        return app(DocumentLoanService::class)->registerLoan($data, (int) auth()->id());
    }
}
