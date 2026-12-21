<?php

namespace App\Filament\Resources\DocumentLoans\Schemas;

use App\Enums\DocumentAvailabilityEnum;
use App\Enums\DocumentConditionEnum;
use App\Models\Document;
use App\Services\Loans\BusinessDayCalculator;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DocumentLoanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Documento y Planilla de Compromiso')
                    ->columns(2)
                    ->schema([
                        Select::make('document_id')
                            ->label('Documento a retirar')
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Document::query()
                                ->where('availability', DocumentAvailabilityEnum::IN_ARCHIVE)
                                ->where('condition', '!=', DocumentConditionEnum::LOST)
                                ->searchByQuery($search)
                                ->limit(30)
                                ->get(['id', 'code', 'title'])
                                ->mapWithKeys(fn (Document $doc): array => [
                                    $doc->id => "{$doc->code} — {$doc->title}",
                                ])
                                ->all())
                            ->getOptionLabelUsing(function (mixed $value): ?string {
                                if (blank($value)) {
                                    return null;
                                }

                                $doc = Document::query()->find($value, ['id', 'code', 'title']);

                                return $doc ? "{$doc->code} — {$doc->title}" : null;
                            })
                            ->placeholder('Escribe código, nombre o asunto para buscar...')
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('requester_name')
                            ->label('Nombre del solicitante')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('Ej. Ana María Gómez'),
                        TextInput::make('requester_office')
                            ->label('Dependencia / Oficina solicitante')
                            ->required()
                            ->maxLength(150)
                            ->placeholder('Ej. Vicerrectoría Administrativa'),
                        TextInput::make('commitment_form_ref')
                            ->label('Referencia planilla de compromiso')
                            ->required()
                            ->maxLength(80)
                            ->placeholder('Ej. PL-2026-045'),
                        DatePicker::make('loan_date')
                            ->label('Fecha de salida')
                            ->default(today())
                            ->required()
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->live()
                            ->helperText(function (Get $get): string {
                                $loanDate = $get('loan_date') ?? today();
                                $due = app(BusinessDayCalculator::class)->addBusinessDays($loanDate, 5);

                                return "Fecha límite calculada (5 días hábiles): {$due->format('d/m/Y')}";
                            }),
                        Textarea::make('loan_notes')
                            ->label('Observaciones de salida')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
