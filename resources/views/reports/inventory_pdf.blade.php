<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reporte de Inventario</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #6366f1; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: #6366f1; color: white; padding: 8px; text-align: left; }
        td { border-bottom: 1px solid #eee; padding: 8px; }
        .text-right { text-align: right; }
        .low-stock { color: #ef4444; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>GESTOCK - ESTADO DE INVENTARIO</h1>
        <p>Fecha de Corte: {{ date('d/m/Y H:i') }}</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Producto</th>
                <th>Categoría</th>
                <th class="text-right">Stock Actual</th>
                <th class="text-right">Precio Costo</th>
                <th class="text-right">Valorizado</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
                @php
                    $totalStock = max(0, $product->stocks->sum('quantity'));
                    $value = $totalStock * $product->cost_price;
                @endphp
            <tr>
                <td>{{ $product->sku }}</td>
                <td>{{ $product->name }}</td>
                <td>{{ $product->category->name ?? 'S/C' }}</td>
                <td class="text-right {{ $totalStock <= 5 ? 'low-stock' : '' }}">
                    {{ $totalStock }}
                </td>
                <td class="text-right">S/ {{ number_format($product->cost_price, 2) }}</td>
                <td class="text-right">S/ {{ number_format($value, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <div style="margin-top: 20px; text-align: right; font-size: 14px;">
        <strong>VALOR TOTAL DEL INVENTARIO: S/ {{ number_format($inventory_value, 2) }}</strong>
    </div>
</body>
</html>