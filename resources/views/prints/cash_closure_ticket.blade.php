<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cierre {{ $closure->closure_number }}</title>
    <style>
        :root { --paper: {{ $width }}mm; --printable: {{ $width === 58 ? '48mm' : '72mm' }}; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        @page { size: var(--paper) auto; margin: 0; }
        body {
            width: var(--printable);
            margin: 0 auto;
            padding: 4mm 0 8mm;
            color: #000;
            background: #fff;
            font-family: "Courier New", monospace;
            font-size: {{ $width === 58 ? '8px' : '10px' }};
            line-height: 1.35;
        }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .title { font-size: {{ $width === 58 ? '10px' : '13px' }}; font-weight: bold; }
        .sep { margin: 5px 0; border-top: 1px dashed #000; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .sale { padding-top: 4px; font-weight: bold; }
        .item { padding-left: 4px; font-size: {{ $width === 58 ? '7px' : '9px' }}; }
        .grand { font-size: {{ $width === 58 ? '10px' : '12px' }}; font-weight: bold; }
        @media screen {
            body { margin: 10px auto; padding: 5mm 2mm 9mm; box-shadow: 0 0 8px rgba(0, 0, 0, .25); }
        }
    </style>
</head>
<body>
@php
    $money = fn ($value) => '$'.number_format((float) $value, 0, ',', '.');
    $methodLabels = ['efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'transferencia' => 'Transfer.', 'cheque' => 'Cheque', 'otro' => 'Otros'];
@endphp
    <div class="center">
        <div class="title">{{ $company->name ?? config('app.name') }}</div>
        <div class="bold">CIERRE DIARIO DE CAJA</div>
        <div>{{ $closure->closure_number }}</div>
    </div>

    <div class="sep"></div>
    Fecha: {{ $closure->closure_date->format('d/m/Y') }}<br>
    Cajera/o: {{ $closure->cashier->name }}<br>
    Cierre: {{ $closure->closed_at->format('H:i') }}

    <div class="sep"></div>
    <table>
        <tr><td>Ventas</td><td class="num">{{ $closure->sales_count }}</td></tr>
        <tr><td>Total vendido</td><td class="num">{{ $money($closure->total_sales) }}</td></tr>
        <tr class="grand"><td>TOTAL COBRADO</td><td class="num">{{ $money($closure->collected_amount) }}</td></tr>
        <tr><td>Pendiente</td><td class="num">{{ $money($closure->pending_amount) }}</td></tr>
    </table>

    <div class="sep"></div>
    <div class="bold">MÉTODOS DE PAGO</div>
    <table>
        @foreach($closure->payment_breakdown as $method => $amount)
            <tr><td>{{ $methodLabels[$method] ?? ucfirst($method) }}</td><td class="num">{{ $money($amount) }}</td></tr>
        @endforeach
    </table>

    <div class="sep"></div>
    <div class="bold">CUADRE DE EFECTIVO</div>
    <table>
        <tr><td>Esperado</td><td class="num">{{ $money($closure->expected_cash) }}</td></tr>
        <tr><td>Declarado</td><td class="num">{{ $money($closure->counted_cash) }}</td></tr>
        <tr class="bold"><td>Diferencia</td><td class="num">{{ $money($closure->cash_difference) }}</td></tr>
    </table>

    <div class="sep"></div>
    <table class="grand">
        <tr><td>COMISIÓN {{ number_format((float) $closure->commission_rate, 2, ',', '.') }}%</td><td class="num">{{ $money($closure->commission_amount) }}</td></tr>
    </table>

    <div class="sep"></div>
    <div class="bold">DETALLE DE VENTAS</div>
    @foreach($closure->sales_snapshot as $sale)
        <div class="sale">{{ $sale['sale_number'] }} · {{ $money($sale['total']) }}</div>
        <div>{{ $sale['customer'] }} · Cobrado {{ $money($sale['paid_amount']) }}</div>
        @foreach($sale['items'] as $item)
            <div class="item">
                {{ rtrim(rtrim(number_format((float) $item['quantity'], 2, ',', '.'), '0'), ',') }}x
                {{ $item['name'] }} — {{ $money($item['total']) }}
            </div>
        @endforeach
    @endforeach

    @if($closure->notes)
        <div class="sep"></div>
        Obs: {{ $closure->notes }}
    @endif

    <div class="sep"></div>
    <div class="center">
        Cerrado por {{ $closure->closedBy->name }}<br>
        {{ $closure->closed_at->format('d/m/Y H:i') }}<br>
        Firma: __________________
    </div>
</body>
</html>
