<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cierre {{ $closure->closure_number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .page { padding: 28px 34px; }
        .header { width: 100%; margin-bottom: 18px; }
        .header td { vertical-align: top; }
        .brand { font-size: 20px; font-weight: bold; color: #166534; }
        .muted { color: #64748b; }
        .document { border: 2px solid #16a34a; padding: 10px 14px; text-align: center; }
        .document strong { display: block; color: #166534; font-size: 13px; }
        .info { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
        .info td { padding: 6px 8px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .metrics { width: 100%; margin-bottom: 15px; border-spacing: 6px; }
        .metric { padding: 10px; border: 1px solid #e2e8f0; background: #f8fafc; }
        .metric span { display: block; color: #64748b; font-size: 8px; text-transform: uppercase; }
        .metric strong { display: block; margin-top: 4px; font-size: 13px; }
        h2 { margin: 15px 0 7px; color: #166534; font-size: 12px; text-transform: uppercase; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th { padding: 6px; background: #166534; color: white; text-align: left; font-size: 8px; text-transform: uppercase; }
        table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .sale-row { font-weight: bold; background: #f8fafc; }
        .item td { color: #475569; font-size: 8px; padding-top: 3px; padding-bottom: 3px; }
        .positive { color: #15803d; }
        .negative { color: #b91c1c; }
        .footer { margin-top: 20px; border-top: 1px solid #cbd5e1; padding-top: 8px; text-align: center; color: #64748b; font-size: 8px; }
    </style>
</head>
<body>
@php
    $money = fn ($value) => '$'.number_format((float) $value, 0, ',', '.');
    $methodLabels = [
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
        'transferencia' => 'Transferencia',
        'cheque' => 'Cheque',
        'otro' => 'Otros',
    ];
@endphp
<div class="page">
    <table class="header">
        <tr>
            <td>
                <div class="brand">{{ $company->name ?? config('app.name') }}</div>
                <div class="muted">
                    @if($company?->ruc) RUT: {{ $company->ruc }}<br>@endif
                    @if($company?->address) {{ $company->address }}<br>@endif
                    @if($company?->phone) {{ $company->phone }}@endif
                </div>
            </td>
            <td width="240">
                <div class="document">
                    <strong>CIERRE DIARIO DE CAJA</strong>
                    {{ $closure->closure_number }}
                </div>
            </td>
        </tr>
    </table>

    <table class="info">
        <tr>
            <td><strong>Fecha:</strong> {{ $closure->closure_date->format('d/m/Y') }}</td>
            <td><strong>Cajera/o:</strong> {{ $closure->cashier->name }}</td>
            <td><strong>Cerrado:</strong> {{ $closure->closed_at->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    <table class="metrics">
        <tr>
            <td class="metric"><span>Ventas</span><strong>{{ $closure->sales_count }}</strong></td>
            <td class="metric"><span>Total vendido</span><strong>{{ $money($closure->total_sales) }}</strong></td>
            <td class="metric"><span>Total cobrado</span><strong>{{ $money($closure->collected_amount) }}</strong></td>
            <td class="metric"><span>Pendiente</span><strong>{{ $money($closure->pending_amount) }}</strong></td>
        </tr>
        <tr>
            <td class="metric"><span>Efectivo esperado</span><strong>{{ $money($closure->expected_cash) }}</strong></td>
            <td class="metric"><span>Efectivo declarado</span><strong>{{ $money($closure->counted_cash) }}</strong></td>
            <td class="metric"><span>Diferencia</span><strong class="{{ $closure->cash_difference == 0 ? 'positive' : 'negative' }}">{{ $money($closure->cash_difference) }}</strong></td>
            <td class="metric"><span>Comisión ({{ number_format((float) $closure->commission_rate, 2, ',', '.') }}%)</span><strong>{{ $money($closure->commission_amount) }}</strong></td>
        </tr>
    </table>

    <h2>Recaudación por método de pago</h2>
    <table class="data">
        <thead><tr><th>Método</th><th class="num">Monto</th></tr></thead>
        <tbody>
        @foreach($closure->payment_breakdown as $method => $amount)
            <tr><td>{{ $methodLabels[$method] ?? ucfirst($method) }}</td><td class="num">{{ $money($amount) }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <h2>Detalle de ventas y productos</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Venta / producto</th>
                <th>Cliente</th>
                <th class="num">Total</th>
                <th class="num">Cobrado</th>
                <th class="num">Pendiente</th>
            </tr>
        </thead>
        <tbody>
        @foreach($closure->sales_snapshot as $sale)
            <tr class="sale-row">
                <td>{{ $sale['sale_number'] }}</td>
                <td>{{ $sale['customer'] }}</td>
                <td class="num">{{ $money($sale['total']) }}</td>
                <td class="num">{{ $money($sale['paid_amount']) }}</td>
                <td class="num">{{ $money($sale['balance']) }}</td>
            </tr>
            @foreach($sale['items'] as $item)
                <tr class="item">
                    <td>↳ {{ $item['name'] }} · {{ $item['sku'] }}</td>
                    <td>{{ rtrim(rtrim(number_format((float) $item['quantity'], 2, ',', '.'), '0'), ',') }} × {{ $money($item['unit_price']) }}</td>
                    <td class="num">{{ $money($item['total']) }}</td>
                    <td></td>
                    <td></td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>

    @if($closure->notes)
        <h2>Observaciones</h2>
        <p>{{ $closure->notes }}</p>
    @endif

    <div class="footer">
        Registro emitido por {{ $closure->closedBy->name }} ·
        Documento generado el {{ now()->format('d/m/Y H:i') }} ·
        La comisión se calcula sobre el total efectivamente cobrado.
    </div>
</div>
</body>
</html>
