<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización {{ $quotation->quotation_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1f2937; }
        .container { padding: 30px 35px; }
        .header { width: 100%; margin-bottom: 25px; }
        .header td { vertical-align: top; }
        .company-name { font-size: 18px; font-weight: bold; color: #111827; }
        .company-info { font-size: 10px; color: #6b7280; line-height: 1.5; }
        .doc-box { border: 2px solid #059669; border-radius: 6px; padding: 12px 18px; text-align: center; width: 220px; }
        .doc-type { font-size: 13px; font-weight: bold; color: #059669; text-transform: uppercase; }
        .doc-number { font-size: 14px; font-weight: bold; margin-top: 4px; }
        .validity { font-size: 9px; color: #b45309; margin-top: 5px; }
        .section-title { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #6b7280; letter-spacing: 0.5px; margin-bottom: 5px; }
        .customer-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 15px; margin-bottom: 20px; }
        .customer-box table { width: 100%; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.items th { background: #059669; color: #fff; font-size: 10px; text-transform: uppercase; padding: 7px 8px; text-align: left; }
        table.items th.num, table.items td.num { text-align: right; }
        table.items td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; }
        table.items tr:nth-child(even) td { background: #f9fafb; }
        .totals { width: 260px; margin-left: auto; margin-bottom: 20px; }
        .totals td { padding: 4px 8px; }
        .totals .label { color: #6b7280; }
        .totals .value { text-align: right; }
        .totals .grand td { font-size: 14px; font-weight: bold; border-top: 2px solid #059669; color: #111827; }
        .terms { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 10px 12px; font-size: 10px; margin-top: 15px; }
        .notes { background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 10px 12px; font-size: 10px; margin-top: 10px; }
        .footer { position: fixed; bottom: 15px; left: 35px; right: 35px; text-align: center; font-size: 9px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 8px; }
    </style>
</head>
<body>
@php
    $money = fn ($value) => '$' . number_format((float) $value, 0, ',', '.');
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
                    <div class="doc-type">Cotización</div>
                    <div class="doc-number">{{ $quotation->quotation_number }}</div>
                    @if($quotation->valid_until)
                        <div class="validity">Válida hasta el {{ $quotation->valid_until->format('d/m/Y') }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="customer-box">
        <div class="section-title">Cliente</div>
        <table>
            <tr>
                <td width="60%">
                    <strong>{{ $quotation->customer->name ?? 'Cliente general' }}</strong><br>
                    @if($quotation->customer?->document_number) Doc: {{ $quotation->customer->document_number }}<br> @endif
                    @if($quotation->customer?->address) {{ $quotation->customer->address }} @endif
                </td>
                <td width="40%">
                    Fecha: <strong>{{ $quotation->quotation_date?->format('d/m/Y') }}</strong><br>
                    Elaborada por: {{ $quotation->user->name ?? '—' }}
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
            @foreach($quotation->items as $item)
                <tr>
                    <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', '.'), '0'), ',') }}</td>
                    <td>{{ $item->product_sku }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="num">{{ $money($item->unit_price) }}</td>
                    <td class="num">{{ $item->discount_percentage > 0 ? number_format((float) $item->discount_percentage, 1) . '%' : '—' }}</td>
                    <td class="num">{{ $money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="label">Subtotal</td><td class="value">{{ $money($quotation->subtotal) }}</td></tr>
        @if($quotation->discount_amount > 0)
            <tr><td class="label">Descuento</td><td class="value">- {{ $money($quotation->discount_amount) }}</td></tr>
        @endif
        <tr><td class="label">Impuesto</td><td class="value">{{ $money($quotation->tax_amount) }}</td></tr>
        <tr class="grand"><td>TOTAL</td><td class="value">{{ $money($quotation->total) }}</td></tr>
    </table>

    @if($quotation->terms)
        <div class="terms"><strong>Términos y condiciones:</strong><br>{{ $quotation->terms }}</div>
    @endif

    @if($quotation->notes)
        <div class="notes"><strong>Notas:</strong> {{ $quotation->notes }}</div>
    @endif

    <div class="footer">
        Esta cotización no constituye un comprobante de venta — {{ $company->name ?? config('app.name') }} — {{ now()->format('d/m/Y H:i') }}
    </div>
</div>
</body>
</html>
