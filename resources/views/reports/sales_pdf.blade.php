<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reporte de Ventas</title>
    <style>
        /* CSS básico compatible con DomPDF */
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #4f46e5; color: white; padding: 10px; text-align: left; text-transform: uppercase; }
        td { border-bottom: 1px solid #eee; padding: 8px; }
        .text-right { text-align: right; }
        .footer { margin-top: 30px; text-align: right; font-size: 14px; }
        .status-paid { color: green; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>GESTOCK - REPORTE DE VENTAS</h1>
        <p>Generado el: {{ date('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>N° Venta</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Estado</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sales as $sale)
            <tr>
                <td>{{ $sale->sale_number }}</td>
                <td>{{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y') }}</td>
                <td>{{ $sale->customer->name }}</td>
                <td>{{ $sale->payment_status == 'paid' ? 'Pagado' : 'Pendiente' }}</td>
                <td class="text-right">S/ {{ number_format($sale->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <strong>TOTAL ACUMULADO: S/ {{ number_format($total_amount, 2) }}</strong>
    </div>
</body>
</html>