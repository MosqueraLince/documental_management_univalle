<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de Salidas Físicas y Copias Autenticadas</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 18px;
        }
        .header {
            border-top: 4px solid #CD1F32;
            border-bottom: 1px solid #cbd5e1;
            padding: 10px 0 8px 0;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 3px 0;
            font-size: 14px;
            color: #1E3A5F;
        }
        .header p {
            margin: 0;
            font-size: 9px;
            color: #475569;
        }
        .meta {
            margin-bottom: 10px;
            font-size: 9px;
            color: #334155;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #f1f5f9;
            color: #0f172a;
            text-align: left;
            font-size: 8px;
            text-transform: uppercase;
            padding: 6px 5px;
            border-bottom: 1px solid #94a3b8;
        }
        td {
            padding: 5px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 9px;
        }
        .mono {
            font-family: DejaVu Sans Mono, monospace;
        }
        .badge-overdue {
            color: #be123c;
            font-weight: bold;
        }
        .badge-closed {
            color: #047857;
        }
        .footer {
            margin-top: 12px;
            font-size: 8px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Archivo Histórico Universitario — Informe de Salidas Físicas</h1>
        <p>Control de planillas de compromiso, plazo de 5 días hábiles y entrega de copias autenticadas</p>
    </div>

    <div class="meta">
        <strong>Oficina:</strong> {{ $officeName }} |
        <strong>Rango:</strong>
        {{ filled($filters['date_from'] ?? null) ? \Carbon\Carbon::parse($filters['date_from'])->format('d/m/Y') : 'Inicio' }}
        –
        {{ filled($filters['date_until'] ?? null) ? \Carbon\Carbon::parse($filters['date_until'])->format('d/m/Y') : 'Hoy' }} |
        <strong>Total registros:</strong> {{ $loans->count() }} |
        <strong>Generado:</strong> {{ $generatedAt->format('d/m/Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Documento</th>
                <th>Tipo / Oficina</th>
                <th>Solicitante</th>
                <th>Planilla</th>
                <th>Salida</th>
                <th>Límite</th>
                <th>Devolución</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($loans as $loan)
                <tr>
                    <td class="mono">{{ $loan->loan_code }}</td>
                    <td>
                        <strong>{{ $loan->document?->title }}</strong><br>
                        <span class="mono">{{ $loan->document?->code }}</span>
                    </td>
                    <td>
                        {{ $loan->document?->documentType?->name }}<br>
                        <span>{{ $loan->document?->office?->name }}</span>
                    </td>
                    <td>
                        {{ $loan->requester_name }}<br>
                        <span>{{ $loan->requester_office }}</span>
                    </td>
                    <td class="mono">{{ $loan->commitment_form_ref }}</td>
                    <td class="mono">{{ $loan->loan_date?->format('d/m/Y') }}</td>
                    <td class="mono">{{ $loan->due_date?->format('d/m/Y') }}</td>
                    <td class="mono">{{ $loan->returned_at?->format('d/m/Y') ?? 'Pendiente' }}</td>
                    <td class="{{ $loan->status->value === 'overdue' ? 'badge-overdue' : ($loan->status->value === 'closed' ? 'badge-closed' : '') }}">
                        {{ $loan->status->getLabel() }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 14px;">No se encontraron salidas para los filtros seleccionados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Sistema de Archivo Histórico Universitario · Generado automáticamente
    </div>
</body>
</html>
