<?php

namespace App\Filament\Resources\Boxes\RelationManagers;

use App\Enums\DocumentConditionEnum;
use App\Filament\Support\Columns\CommonColumns;
use App\Models\Box;
use App\Services\Archive\DocumentCatalogService;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documentos en esta Caja (Alta Rápida)';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Nombre / Asunto del documento')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull()
                    ->placeholder('Ej. Contrato prestación de servicios — Juan López'),
                DatePicker::make('document_date')
                    ->label('Fecha exacta del documento')
                    ->required()
                    ->native(false)
                    ->displayFormat('d/m/Y'),
                TextInput::make('folder_number')
                    ->label('N° de carpeta (opcional)')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->prefix('Carpeta')
                    ->placeholder('Ej. 1'),
                Select::make('condition')
                    ->label('Estado físico')
                    ->options(DocumentConditionEnum::class)
                    ->default(DocumentConditionEnum::GOOD->value)
                    ->required(),
                Textarea::make('observations')
                    ->label('Observaciones')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('DOCUMENTO')
                    ->weight('semibold')
                    ->description(fn ($record): string => $record->code)
                    ->searchable(['title', 'code'])
                    ->wrap(),
                CommonColumns::dateColumn('document_date', 'FECHA'),
                TextColumn::make('folder_number')
                    ->label('CARPETA')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? "Carpeta {$state}" : '—')
                    ->extraAttributes(['class' => 'font-mono tabular-nums']),
                CommonColumns::badgeColumn('condition', 'ESTADO FÍSICO'),
                CommonColumns::badgeColumn('availability', 'DISPONIBILIDAD'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar documento a esta caja')
                    ->icon('heroicon-m-plus')
                    ->using(function (array $data): Model {
                        /** @var Box $box */
                        $box = $this->getOwnerRecord();

                        return app(DocumentCatalogService::class)->create([
                            ...$data,
                            'office_id' => $box->office_id,
                            'document_type_id' => $box->document_type_id,
                            'storage_mode' => 'box',
                            'box_id' => $box->id,
                        ]);
                    }),
            ])
            ->emptyStateHeading('Esta caja aún no tiene documentos')
            ->emptyStateDescription('Usa "Agregar documento a esta caja" para catalogar expedientes heredando automáticamente la oficina y el tipo documental.');
    }
}
