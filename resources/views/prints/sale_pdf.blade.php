<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Venta {{ $sale->serie }}-{{ str_pad($sale->correlative, 8, '0', STR_PAD_LEFT) }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; }
        .container { padding: 30px 35px; }
        .header { width: 100%; margin-bottom: 25px; }
        .header td { vertical-align: top; }
        .company-name { font-size: 18px; font-weight: bold; color: #111827; }
        .company-info { font-size: 10px; color: #6b7280; line-height: 1.5; }
        .doc-box { border: 2px solid #1d4ed8; border-radius: 6px; padding: 12px 18px; text-align: center; width: 220px; }
        .doc-type { font-size: 13px; font-weight: bold; color: #1d4ed8; text-transform: uppercase; }
        .doc-number { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; margin-bottom: 5px; }
        .customer-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 15px; margin-bottom: 20px; }
        .customer-box table { width: 100%; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.items th { background: #1d4ed8; color: #fff; font-size: 10px; text-transform: uppercase; padding: 7px 8px; text-align: left; }
        table.items th.num, table.items td.num { text-align: right; }
        table.items td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        table.items tr:nth-child(even) td { background: #f9fafb; }
        .totals { width: 260px; margin-left: auto; margin-bottom: 20px; }
        .totals td { padding: 4px 8px; }
        .totals .label { color: #6b7280; }
        .totals .value { text-align: right; }
        .totals .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #1d4ed8; color: #111827; }
        .payments th { background: #f3f4f6; color: #374151; font-size: 10px; padding: 6px 8px; text-align: left; }
        .notes { background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 10px 12px; font-size: 10px; margin-top: 15px; }
        .footer { position: fixed; bottom: 15px; left: 35px; right: 35px; text-align: center; font-size: 9px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 8px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .badge-paid { background: #d1fae5; color: #065f46; }
        .badge-pending { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
@php
    $money = fn ($value) => '$' . number_format((float) $value, 0, ',', '.');
    $docTypes = ['factura' => 'Factura', 'boleta' => 'Boleta de Venta', 'nota_venta' => 'Orden de Compra'];
    $unitLabels = ['unidad' => 'un.', 'kg' => 'kg', 'litro' => 'L', 'metro' => 'm', 'caja' => 'cajas', 'paquete' => 'paq.'];
    $qty = fn ($item) => rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',')
        .' '.($unitLabels[$item->product?->unit ?? 'unidad'] ?? ($item->product?->unit ?? 'un.'));
@endphp
<div class="container">
    <table class="header">
        <tr>
            <td>
                <div class="company-name">{{ $company->name ?? config('app.name') }}</div>
                <div class="company-info">
                    @if($company?->business_name) {{ $company->business_name }}<br> @endif
                    @if($company?->ruc) RUT: {{ $company->ruc }}<br> @endif
                    @if($company?->address) {{ $company->address }}<br> @endif
                    @if($company?->phone) Tel: {{ $company->phone }} @endif
                    @if($company?->email) — {{ $company->email }} @endif
                </div>
            </td>
            <td align="right">
                <div class="doc-box">
                    <div class="doc-type">{{ $docTypes[$sale->document_type] ?? $sale->document_type }}</div>
                    <div class="doc-number">{{ $sale->serie }}-{{ str_pad($sale->correlative, 8, '0', STR_PAD_LEFT) }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="customer-box">
        <div class="section-title">Cliente</div>
        <table>
            <tr>
                <td width="60%">
                    <strong>{{ $sale->customer->name ?? 'Cliente general' }}</strong><br>
                    @if($sale->customer?->document_number) Doc: {{ $sale->customer->document_number }}<br> @endif
                    @if($sale->customer?->address) {{ $sale->customer->address }}<br> @endif
                    Entrega: <strong>{{ $sale->requires_delivery ? 'Despacho a domicilio' : 'Retiro en local' }}</strong>
                    @if($sale->requires_delivery && $sale->delivery_address)
                        <br>Dirección de despacho: {{ $sale->delivery_address }}
                    @endif
                    @if($sale->requires_delivery)
                        <br>Horario preferido: {{ $sale->delivery_time ? substr($sale->delivery_time, 0, 5).' hrs' : 'Sin horario específico' }}
                    @endif
                </td>
                <td width="40%">
                    Fecha de emisión: <strong>{{ $sale->sale_date?->format('d/m/Y') }}</strong><br>
                    @if($sale->due_date) Vencimiento: <strong>{{ $sale->due_date->format('d/m/Y') }}</strong><br> @endif
                    Vendedor: {{ $sale->user->name ?? '—' }}
                </td>
            </tr>
        </table>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th width="8%">Cant.</th>
                <th width="14%">SKU</th>
                <th>Descripción</th>
                <th class="num" width="15%">P. Unit.</th>
                <th class="num" width="10%">Desc.</th>
                <th class="num" width="15%">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr>
                    <td>{{ $qty($item) }}</td>
                    <td>{{ $item->product_sku }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="num">{{ $money($item->unit_price) }}</td>
                    <td class="num">{{ $item->discount_amount > 0 ? '- '.$money($item->discount_amount) : '—' }}</td>
                    <td class="num">{{ $money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="label">Subtotal</td><td class="value">{{ $money($sale->subtotal) }}</td></tr>
        @if($sale->discount_amount > 0)
            <tr><td class="label">Descuento</td><td class="value">- {{ $money($sale->discount_amount) }}</td></tr>
        @endif
        <tr><td class="label">Impuesto ({{ number_format((float) $sale->tax_rate, 1) }}%)</td><td class="value">{{ $money($sale->tax_amount) }}</td></tr>
        <tr class="grand"><td>TOTAL</td><td class="value">{{ $money($sale->total) }}</td></tr>
        <tr>
            <td class="label">Pagado</td>
            <td class="value">
                {{ $money($sale->paid_amount) }}
                <span class="badge {{ $sale->balance <= 0 ? 'badge-paid' : 'badge-pending' }}">
                    {{ $sale->balance <= 0 ? 'PAGADO' : 'PENDIENTE' }}
                </span>
            </td>
        </tr>
        @if($sale->balance > 0)
            <tr><td class="label">Saldo</td><td class="value"><strong>{{ $money($sale->balance) }}</strong></td></tr>
        @endif
    </table>

    @if($sale->payments->isNotEmpty())
        <div class="section-title">Pagos registrados</div>
        <table class="items payments">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Método</th>
                    <th>Referencia</th>
                    <th class="num">Monto</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->payments as $payment)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($payment->payment_date)->format('d/m/Y') }}</td>
                        <td>{{ ucfirst($payment->payment_method) }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td class="num">{{ $money($payment->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($sale->notes)
        <div class="notes"><strong>Notas:</strong> {{ $sale->notes }}</div>
    @endif

    <div class="footer">
        Documento generado el {{ now()->format('d/m/Y H:i') }} — {{ $company->name ?? config('app.name') }}
    </div>
</div>
</body>
</html>
