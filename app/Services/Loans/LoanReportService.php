<?php

namespace App\Services\Loans;

use App\Enums\LoanStatusEnum;
use App\Models\DocumentLoan;
use App\Models\Office;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoanReportService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, DocumentLoan>
     */
    public function getLoansForReport(array $filters = []): Collection
    {
        $query = DocumentLoan::query()
            ->with([
                'document.office',
                'document.documentType',
                'registeredBy',
                'closedBy',
            ])
            ->orderByDesc('loan_date')
            ->orderByDesc('id');

        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate('loan_date', '>=', $filters['date_from']);
        }

        if (filled($filters['date_until'] ?? null)) {
            $query->whereDate('loan_date', '<=', $filters['date_until']);
        }

        if (filled($filters['office_id'] ?? null)) {
            $officeId = (int) $filters['office_id'];
            $query->whereHas('document', fn (Builder $q): Builder => $q->where('office_id', $officeId));
        }

        if (filled($filters['status'] ?? null)) {
            match ($filters['status']) {
                LoanStatusEnum::ACTIVE->value => $query->activeOnly(),
                LoanStatusEnum::DUE_SOON->value => $query->dueSoon(),
                LoanStatusEnum::OVERDUE->value => $query->overdue(),
                LoanStatusEnum::CLOSED->value => $query->closed(),
                default => null,
            };
        }

        return $query->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportPdf(array $filters = []): StreamedResponse
    {
        $loans = $this->getLoansForReport($filters);
        $officeName = filled($filters['office_id'] ?? null)
            ? Office::query()->find((int) $filters['office_id'])?->name
            : 'Todas las oficinas';

        $pdf = Pdf::loadView('reports.loans-pdf', [
            'loans' => $loans,
            'filters' => $filters,
            'officeName' => $officeName,
            'generatedAt' => now(),
        ])->setPaper('letter', 'landscape');

        $filename = 'informe-salidas-'.now()->format('Y-m-d').'.pdf';

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportExcel(array $filters = []): StreamedResponse
    {
        $loans = $this->getLoansForReport($filters);
        $filename = 'informe-salidas-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($loans): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'Código Salida',
                'Código Documento',
                'Documento',
                'Tipo Documental',
                'Oficina Productora',
                'Solicitante',
                'Dependencia Solicitante',
                'Planilla Compromiso',
                'Fecha Salida',
                'Fecha Límite (5 días hábiles)',
                'Fecha Devolución',
                'Copia Autenticada Entregada',
                'Estado',
            ]));

            foreach ($loans as $loan) {
                $writer->addRow(Row::fromValues([
                    $loan->loan_code,
                    $loan->document?->code ?? '',
                    $loan->document?->title ?? '',
                    $loan->document?->documentType?->name ?? '',
                    $loan->document?->office?->name ?? '',
                    $loan->requester_name,
                    $loan->requester_office,
                    $loan->commitment_form_ref,
                    $loan->loan_date?->format('d/m/Y') ?? '',
                    $loan->due_date?->format('d/m/Y') ?? '',
                    $loan->returned_at?->format('d/m/Y H:i') ?? 'Pendiente',
                    $loan->certified_copy_delivered ? 'Sí' : 'No',
                    $loan->status->getLabel(),
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
