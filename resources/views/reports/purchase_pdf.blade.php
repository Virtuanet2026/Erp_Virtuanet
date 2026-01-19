<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reporte de Compras</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #10b981; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #10b981; color: white; padding: 8px; text-align: left; }
        td { border-bottom: 1px solid #eee; padding: 8px; }
        .text-right { text-align: right; }
        .footer { margin-top: 20px; text-align: right; font-size: 13px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>GESTOCK - REPORTE DE COMPRAS</h1>
        <p>Generado el: {{ date('d/m/Y H:i') }}</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>N° Compra</th>
                <th>Fecha</th>
                <th>Proveedor</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchases as $purchase)
            <tr>
                <td>{{ $purchase->purchase_number }}</td>
                <td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d/m/Y') }}</td>
                <td>{{ $purchase->supplier->name }}</td>
                <td class="text-right">S/ {{ number_format($purchase->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div class="footer">
        TOTAL EN COMPRAS: S/ {{ number_format($total_amount, 2) }}
    </div>
</body>
</html>