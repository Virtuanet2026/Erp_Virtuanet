<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 22px 28px 38px; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #fff;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9px;
            color: #1f2937;
        }
        .brand-header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px solid #166534;
            margin-bottom: 12px;
        }
        .brand-header td { padding: 0 0 10px; vertical-align: middle; }
        .logo-cell { width: 82px; }
        .logo { width: 68px; height: 68px; object-fit: contain; }
        h1 {
            margin: 0 0 4px;
            color: #166534;
            font-size: 20px;
            line-height: 1.1;
            text-transform: uppercase;
        }
        .company-name { font-size: 11px; font-weight: bold; margin-bottom: 3px; }
        .meta { color: #64748b; line-height: 1.45; }
        .generated {
            width: 165px;
            text-align: right;
            color: #64748b;
            font-size: 8px;
        }
        .summary {
            width: 100%;
            border-collapse: separate;
            border-spacing: 5px 0;
            margin: 0 -5px 12px;
        }
        .summary td {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #f97316;
            padding: 7px 8px;
        }
        .summary-label {
            color: #166534;
            font-size: 7px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .summary-value { color: #111827; font-size: 12px; font-weight: bold; }
        .report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report-table thead { display: table-header-group; }
        .report-table th {
            padding: 7px 6px;
            background: #166534;
            border: 1px solid #14532d;
            color: #fff;
            font-size: 8px;
            text-align: left;
            text-transform: uppercase;
            vertical-align: middle;
        }
        .report-table td {
            background: #fff;
            padding: 6px;
            border: 1px solid #e2e8f0;
            vertical-align: middle;
            word-wrap: break-word;
        }
        .report-table tbody tr:nth-child(even) td { background: #f8fafc; }
        .report-table tfoot td {
            background: #dcfce7;
            border-top: 2px solid #166534;
            color: #166534;
            font-weight: bold;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .empty { padding: 24px !important; color: #64748b; text-align: center; }
        .footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -24px;
            height: 20px;
            border-top: 1px solid #d1d5db;
            color: #64748b;
            font-size: 8px;
            padding-top: 6px;
        }
        .footer-right { float: right; }
    </style>
</head>
<body>
    @php
        $companyName = $company?->business_name ?: ($company?->name ?: 'FreshMarket');
        $companyMeta = array_filter([$company?->address, $company?->phone, $company?->email]);
    @endphp

    <div class="footer">
        FreshMarket · {{ $title }}
        <span class="footer-right">Documento generado por el sistema ERP</span>
    </div>

    <table class="brand-header">
        <tr>
            <td class="logo-cell">
                <img class="logo" src="{{ public_path('images/fresh-market-logo.png') }}" alt="FreshMarket">
            </td>
            <td>
                <h1>{{ $title }}</h1>
                <div class="company-name">{{ $companyName }}</div>
                <div class="meta">{{ $subtitle }}</div>
                @if($companyMeta !== [])
                    <div class="meta">{{ implode(' · ', $companyMeta) }}</div>
                @endif
            </td>
            <td class="generated">
                <strong>Fecha de emisión</strong><br>
                {{ now()->format('d/m/Y H:i') }}<br><br>
                <strong>Registros</strong><br>
                {{ count($rows) }}
            </td>
        </tr>
    </table>

    @if($summaries !== [])
        <table class="summary">
            <tr>
                @foreach($summaries as $summary)
                    <td>
                        <div class="summary-label">{{ $summary['label'] }}</div>
                        <div class="summary-value">
                            @if(($summary['type'] ?? 'text') === 'currency')
                                $ {{ number_format((float) $summary['value'], 0, ',', '.') }}
                            @elseif(($summary['type'] ?? 'text') === 'integer')
                                {{ number_format((float) $summary['value'], 0, ',', '.') }}
                            @elseif(($summary['type'] ?? 'text') === 'decimal')
                                {{ number_format((float) $summary['value'], 2, ',', '.') }}
                            @else
                                {{ $summary['value'] }}
                            @endif
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="report-table">
        <thead>
            <tr>
                @foreach($columns as $column)
                    <th
                        class="{{ in_array($column['type'] ?? 'text', ['currency', 'integer', 'decimal'], true) ? 'text-right' : '' }}"
                        @if(isset($column['pdf_width'])) style="width: {{ $column['pdf_width'] }};" @endif
                    >
                        {{ $column['label'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($columns as $column)
                        @php
                            $type = $column['type'] ?? 'text';
                            $value = $row[$column['key']] ?? '';
                        @endphp
                        <td class="{{ in_array($type, ['currency', 'integer', 'decimal'], true) ? 'text-right' : '' }}">
                            @if($type === 'currency')
                                $ {{ number_format((float) $value, 0, ',', '.') }}
                            @elseif($type === 'integer')
                                {{ number_format((float) $value, 0, ',', '.') }}
                            @elseif($type === 'decimal')
                                {{ number_format((float) $value, 2, ',', '.') }}
                            @else
                                {{ $value }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($columns) }}">No hay registros para los filtros seleccionados.</td>
                </tr>
            @endforelse
        </tbody>
        @if($rows !== [] && collect($columns)->contains(fn ($column) => $column['total'] ?? false))
            <tfoot>
                <tr>
                    @foreach($columns as $index => $column)
                        <td class="{{ in_array($column['type'] ?? 'text', ['currency', 'integer', 'decimal'], true) ? 'text-right' : '' }}">
                            @if($index === 0)
                                TOTALES
                            @elseif($column['total'] ?? false)
                                @php $total = collect($rows)->sum($column['key']); @endphp
                                @if(($column['type'] ?? 'text') === 'currency')
                                    $ {{ number_format((float) $total, 0, ',', '.') }}
                                @elseif(($column['type'] ?? 'text') === 'integer')
                                    {{ number_format((float) $total, 0, ',', '.') }}
                                @else
                                    {{ number_format((float) $total, 2, ',', '.') }}
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>
