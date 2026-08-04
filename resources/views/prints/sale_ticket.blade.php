<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Ticket {{ $sale->serie }}-{{ str_pad($sale->correlative, 8, '0', STR_PAD_LEFT) }}</title>
    <style>
        /* Área imprimible típica: 80mm → 72mm, 58mm → 48mm */
        :root { --paper: {{ $width }}mm; --printable: {{ $width === 58 ? '48mm' : '72mm' }}; }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page { size: var(--paper) auto; margin: 0; }

        html, body { background: #fff; }
        body {
            width: var(--printable);
            margin: 0 auto;
            padding: 4mm 0 8mm;
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $width === 58 ? '9px' : '11px' }};
            line-height: 1.35;
            color: #000;
        }

        .center { text-align: center; }
        .bold { font-weight: bold; }
        .company { font-size: {{ $width === 58 ? '11px' : '13px' }}; font-weight: bold; }
        .small { font-size: {{ $width === 58 ? '8px' : '9px' }}; }
        .sep { border-top: 1px dashed #000; margin: 5px 0; }

        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 1px 0; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }

        .items th { border-bottom: 1px dashed #000; text-align: left; font-size: inherit; }
        .items th.num { text-align: right; }
        .item-name td { padding-top: 3px; word-break: break-word; }

        .totals td { padding: 1px 0; }
        .grand { font-size: {{ $width === 58 ? '11px' : '14px' }}; font-weight: bold; }

        @media screen {
            body { box-shadow: 0 0 8px rgba(0,0,0,.25); margin: 10px auto; padding: 6mm 2mm 10mm; }
        }
    </style>
</head>
<body>
@php
    $money = fn ($value) => '$' . number_format((float) $value, 0, ',', '.');
    $docTypes = ['factura' => 'FACTURA', 'boleta' => 'BOLETA', 'nota_venta' => 'ORDEN DE COMPRA'];
    $unitLabels = ['unidad' => 'un.', 'kg' => 'kg', 'litro' => 'L', 'metro' => 'm', 'caja' => 'cajas', 'paquete' => 'paq.'];
    $qty = fn ($item) => rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',')
        .' '.($unitLabels[$item->product?->unit ?? 'unidad'] ?? ($item->product?->unit ?? 'un.'));
@endphp

    <div class="center">
        <div class="company">{{ $company->name ?? config('app.name') }}</div>
        <div class="small">
            @if($company?->ruc) RUT: {{ $company->ruc }}<br> @endif
            @if($company?->address) {{ $company->address }}<br> @endif
            @if($company?->phone) Tel: {{ $company->phone }} @endif
        </div>
    </div>

    <div class="sep"></div>

    <div class="center bold">
        {{ $docTypes[$sale->document_type] ?? strtoupper($sale->document_type) }}<br>
        {{ $sale->serie }}-{{ str_pad($sale->correlative, 8, '0', STR_PAD_LEFT) }}
    </div>

    <div class="sep"></div>

    <div class="small">
        Fecha: {{ $sale->sale_date?->format('d/m/Y') }} {{ $sale->created_at?->format('H:i') }}<br>
        Cliente: {{ $sale->customer->name ?? 'Cliente general' }}<br>
        @if($sale->customer?->document_number) Doc: {{ $sale->customer->document_number }}<br> @endif
        Entrega: {{ $sale->requires_delivery ? 'Despacho a domicilio' : 'Retiro en local' }}<br>
        @if($sale->requires_delivery && $sale->delivery_address) Dirección: {{ $sale->delivery_address }}<br> @endif
        @if($sale->requires_delivery) Horario: {{ $sale->delivery_time ? substr($sale->delivery_time, 0, 5).' hrs' : 'Sin horario específico' }}<br> @endif
        Atendido por: {{ $sale->user->name ?? '—' }}
    </div>

    <div class="sep"></div>

    <table class="items">
        <thead>
            <tr>
                <th>Cant</th>
                <th class="num">P.Unit</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr class="item-name">
                    <td colspan="3" class="bold">{{ $item->product_name }}</td>
                </tr>
                <tr>
                    <td>{{ $qty($item) }}</td>
                    <td class="num">{{ $money($item->unit_price) }}</td>
                    <td class="num">{{ $money($item->total) }}</td>
                </tr>
                @if($item->discount_amount > 0)
                    <tr>
                        <td colspan="2" class="small">Descuento</td>
                        <td class="num small">-{{ $money($item->discount_amount) }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <div class="sep"></div>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">{{ $money($sale->subtotal) }}</td></tr>
        @if($sale->discount_amount > 0)
            <tr><td>Descuento</td><td class="num">-{{ $money($sale->discount_amount) }}</td></tr>
        @endif
        <tr><td>Impuesto ({{ number_format((float) $sale->tax_rate, 1) }}%)</td><td class="num">{{ $money($sale->tax_amount) }}</td></tr>
        <tr class="grand"><td>TOTAL</td><td class="num">{{ $money($sale->total) }}</td></tr>
        @if($sale->balance > 0 && $sale->paid_amount > 0)
            <tr><td>Abonado</td><td class="num">{{ $money($sale->paid_amount) }}</td></tr>
        @endif
        @if($sale->balance > 0)
            <tr class="bold"><td>Saldo</td><td class="num">{{ $money($sale->balance) }}</td></tr>
        @endif
    </table>

    @if($sale->payments->isNotEmpty())
        <div class="sep"></div>
        <div class="small">
            @foreach($sale->payments as $payment)
                {{ ucfirst($payment->payment_method) }}: {{ $money($payment->amount) }}<br>
            @endforeach
        </div>
    @endif

    <div class="sep"></div>

    <div class="center small">
        @if($sale->notes) {{ $sale->notes }}<br><br> @endif
        ¡Gracias por su compra!<br>
        {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
