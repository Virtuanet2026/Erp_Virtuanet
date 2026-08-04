<?php

namespace Database\Seeders;

use App\Models\AccountPayable;
use App\Models\AccountPayablePayment;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Reception;
use App\Models\ReceptionItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FreshMarketDemoSeeder extends Seeder
{
    private const TAX_RATE = 19;

    public function run(): void
    {
        DB::transaction(function (): void {
            $company = Company::query()->firstOrFail();
            $company->update(['name' => 'FreshMarket']);
            $user = User::query()
                ->where('company_id', $company->id)
                ->orderBy('id')
                ->firstOrFail();

            $categories = $this->seedCategories($company->id);
            $warehouse = $this->seedWarehouse($company->id, $user->id);
            $products = $this->seedProducts($company->id, $categories);
            $customers = $this->seedCustomers($company->id);
            $supplier = $this->seedSupplier($company->id);

            $purchaseEvents = $this->seedPurchases(
                $company->id,
                $user->id,
                $warehouse->id,
                $supplier,
                $products,
            );

            $saleEvents = $this->seedSales(
                $company->id,
                $user->id,
                $customers,
                $products,
            );

            $this->seedInventory(
                $user->id,
                $warehouse->id,
                $products,
                [...$purchaseEvents, ...$saleEvents],
            );

            $this->refreshBalances($customers, $supplier);
            $this->seedActivity($company->id, $user->id);

            Cache::flush();
        });

        $this->command?->info('Demo FreshMarket cargado: 8 productos, 5 clientes, 3 compras y 10 ventas.');
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(int $companyId): array
    {
        $categories = [];

        foreach ([
            'frutas' => ['name' => 'Frutas', 'description' => 'Frutas frescas de temporada', 'order' => 1],
            'verduras' => ['name' => 'Verduras', 'description' => 'Verduras y hortalizas frescas', 'order' => 2],
        ] as $slug => $attributes) {
            $categories[$slug] = Category::query()->updateOrCreate(
                ['company_id' => $companyId, 'slug' => 'freshmarket-'.$slug],
                [...$attributes, 'is_active' => true],
            );
        }

        return $categories;
    }

    private function seedWarehouse(int $companyId, int $managerId): Warehouse
    {
        return Warehouse::query()->updateOrCreate(
            ['company_id' => $companyId, 'code' => 'BOD-FM'],
            [
                'name' => 'Bodega Principal FreshMarket',
                'address' => 'Av. Mercado 2450, Santiago',
                'phone' => '+56 2 2345 6789',
                'manager_id' => $managerId,
                'is_active' => true,
            ],
        );
    }

    /**
     * @param  array<string, Category>  $categories
     * @return array<string, Product>
     */
    private function seedProducts(int $companyId, array $categories): array
    {
        $catalog = [
            'apple' => [
                'category' => 'frutas',
                'name' => 'Manzana Fuji',
                'sku' => 'FM-FRU-001',
                'barcode' => '7800001000011',
                'description' => 'Manzana Fuji crujiente, dulce y seleccionada. Precio por kilogramo.',
                'cost_price' => 950,
                'sale_price' => 1690,
                'wholesale_price' => 1490,
                'min_stock' => 30,
                'max_stock' => 220,
                'unit' => 'kg',
                'image' => 'products/demo/manzana-fuji.jpg',
            ],
            'banana' => [
                'category' => 'frutas',
                'name' => 'Plátano',
                'sku' => 'FM-FRU-002',
                'barcode' => '7800001000028',
                'description' => 'Plátano maduro de consumo diario. Precio por kilogramo.',
                'cost_price' => 850,
                'sale_price' => 1490,
                'wholesale_price' => 1290,
                'min_stock' => 25,
                'max_stock' => 220,
                'unit' => 'kg',
                'image' => 'products/demo/platano.jpg',
            ],
            'orange' => [
                'category' => 'frutas',
                'name' => 'Naranja para jugo',
                'sku' => 'FM-FRU-003',
                'barcode' => '7800001000035',
                'description' => 'Naranja jugosa seleccionada. Precio por kilogramo.',
                'cost_price' => 700,
                'sale_price' => 1290,
                'wholesale_price' => 1090,
                'min_stock' => 30,
                'max_stock' => 250,
                'unit' => 'kg',
                'image' => 'products/demo/naranja.jpg',
            ],
            'avocado' => [
                'category' => 'frutas',
                'name' => 'Palta Hass',
                'sku' => 'FM-FRU-004',
                'barcode' => '7800001000042',
                'description' => 'Palta Hass cremosa en punto de consumo. Precio por kilogramo.',
                'cost_price' => 2900,
                'sale_price' => 4490,
                'wholesale_price' => 4190,
                'min_stock' => 18,
                'max_stock' => 120,
                'unit' => 'kg',
                'image' => 'products/demo/palta-hass.jpg',
            ],
            'tomato' => [
                'category' => 'verduras',
                'name' => 'Tomate larga vida',
                'sku' => 'FM-VER-001',
                'barcode' => '7800002000010',
                'description' => 'Tomate firme y fresco para ensaladas. Precio por kilogramo.',
                'cost_price' => 900,
                'sale_price' => 1590,
                'wholesale_price' => 1390,
                'min_stock' => 70,
                'max_stock' => 180,
                'unit' => 'kg',
                'image' => 'products/demo/tomate.jpg',
            ],
            'potato' => [
                'category' => 'verduras',
                'name' => 'Papa cosecha',
                'sku' => 'FM-VER-002',
                'barcode' => '7800002000027',
                'description' => 'Papa de cosecha nacional, lavada y seleccionada. Precio por kilogramo.',
                'cost_price' => 600,
                'sale_price' => 1090,
                'wholesale_price' => 890,
                'min_stock' => 40,
                'max_stock' => 320,
                'unit' => 'kg',
                'image' => 'products/demo/papa.jpg',
            ],
            'onion' => [
                'category' => 'verduras',
                'name' => 'Cebolla nueva',
                'sku' => 'FM-VER-003',
                'barcode' => '7800002000034',
                'description' => 'Cebolla nueva de calibre mediano. Precio por kilogramo.',
                'cost_price' => 650,
                'sale_price' => 1190,
                'wholesale_price' => 990,
                'min_stock' => 25,
                'max_stock' => 200,
                'unit' => 'kg',
                'image' => 'products/demo/cebolla.jpg',
            ],
            'lettuce' => [
                'category' => 'verduras',
                'name' => 'Lechuga escarola',
                'sku' => 'FM-VER-004',
                'barcode' => '7800002000041',
                'description' => 'Lechuga escarola fresca y limpia. Precio por unidad.',
                'cost_price' => 550,
                'sale_price' => 990,
                'wholesale_price' => 850,
                'min_stock' => 45,
                'max_stock' => 120,
                'unit' => 'unidad',
                'image' => 'products/demo/lechuga.jpg',
            ],
        ];

        $products = [];

        foreach ($catalog as $key => $attributes) {
            $category = $categories[$attributes['category']];
            unset($attributes['category']);
            $image = $attributes['image'];
            unset($attributes['image']);

            $products[$key] = Product::query()->updateOrCreate(
                ['sku' => $attributes['sku']],
                [
                    ...$attributes,
                    'company_id' => $companyId,
                    'category_id' => $category->id,
                    'slug' => 'freshmarket-'.strtolower(str_replace('FM-', '', $attributes['sku'])),
                    'is_active' => true,
                    'track_stock' => true,
                    'images' => [$image],
                    'variants' => null,
                ],
            );
        }

        return $products;
    }

    /**
     * @return array<string, Customer>
     */
    private function seedCustomers(int $companyId): array
    {
        $customers = [
            'store' => [
                'name' => 'Almacén Don José',
                'type' => 'empresa',
                'document_number' => '76.345.210-8',
                'email' => 'compras@almacendonjose.cl',
                'phone' => '+56 2 2711 4820',
                'address' => 'Av. Matta 1180',
                'city' => 'Santiago',
                'credit_limit' => 850000,
            ],
            'restaurant' => [
                'name' => 'Restaurante La Huerta',
                'type' => 'empresa',
                'document_number' => '77.102.884-3',
                'email' => 'administracion@lahuerta.cl',
                'phone' => '+56 2 2890 1140',
                'address' => 'Providencia 1842',
                'city' => 'Providencia',
                'credit_limit' => 1200000,
            ],
            'coffee' => [
                'name' => 'Cafetería Central',
                'type' => 'empresa',
                'document_number' => '76.908.443-1',
                'email' => 'pedidos@cafeteriacentral.cl',
                'phone' => '+56 2 2632 0901',
                'address' => 'Huérfanos 740',
                'city' => 'Santiago',
                'credit_limit' => 600000,
            ],
            'maria' => [
                'name' => 'María González',
                'type' => 'persona',
                'document_number' => '15.482.910-6',
                'email' => 'maria.gonzalez@example.cl',
                'mobile' => '+56 9 6123 4587',
                'address' => 'Los Aromos 325',
                'city' => 'Ñuñoa',
                'credit_limit' => 150000,
            ],
            'juan' => [
                'name' => 'Juan Pérez',
                'type' => 'persona',
                'document_number' => '18.220.451-2',
                'email' => 'juan.perez@example.cl',
                'mobile' => '+56 9 7442 1088',
                'address' => 'Las Encinas 912',
                'city' => 'Macul',
                'credit_limit' => 100000,
            ],
        ];

        foreach ($customers as $key => $attributes) {
            $customers[$key] = Customer::query()->updateOrCreate(
                ['company_id' => $companyId, 'document_number' => $attributes['document_number']],
                [
                    ...$attributes,
                    'document_type' => 'RUT',
                    'state' => 'Región Metropolitana',
                    'country' => 'Chile',
                    'current_balance' => 0,
                    'is_active' => true,
                ],
            );
        }

        return $customers;
    }

    private function seedSupplier(int $companyId): Supplier
    {
        return Supplier::query()->updateOrCreate(
            ['company_id' => $companyId, 'document_number' => '76.555.980-5'],
            [
                'name' => 'Distribuidora Valle Central SpA',
                'type' => 'empresa',
                'document_type' => 'RUT',
                'email' => 'ventas@vallecentral.example.cl',
                'phone' => '+56 2 2555 0190',
                'mobile' => '+56 9 8330 1245',
                'address' => 'Camino Agrícola 4800',
                'city' => 'Pudahuel',
                'state' => 'Región Metropolitana',
                'country' => 'Chile',
                'website' => null,
                'credit_days' => 30,
                'current_balance' => 0,
                'is_active' => true,
            ],
        );
    }

    /**
     * @param  array<string, Product>  $products
     * @return array<int, array<string, mixed>>
     */
    private function seedPurchases(
        int $companyId,
        int $userId,
        int $warehouseId,
        Supplier $supplier,
        array $products,
    ): array {
        $now = CarbonImmutable::now();
        $previousMonth = $now->subMonthNoOverflow()->startOfMonth();
        $currentMonth = $now->startOfMonth();

        $purchases = [
            [
                'number' => 'FM-OC-0001',
                'date' => $previousMonth->addDays(3),
                'status' => 'received',
                'payment_status' => 'paid',
                'paid_ratio' => 1,
                'terms' => 'credito_15',
                'items' => ['apple' => 100, 'banana' => 100, 'orange' => 100, 'avocado' => 50, 'potato' => 180, 'onion' => 100],
            ],
            [
                'number' => 'FM-OC-0002',
                'date' => $currentMonth->addDays(2),
                'status' => 'received',
                'payment_status' => 'partial',
                'paid_ratio' => 0.45,
                'terms' => 'credito_30',
                'items' => ['apple' => 80, 'banana' => 90, 'orange' => 100, 'avocado' => 60, 'tomato' => 130, 'potato' => 100, 'onion' => 80, 'lettuce' => 80],
            ],
            [
                'number' => 'FM-OC-0003',
                'date' => $currentMonth->addDays(18),
                'status' => 'confirmed',
                'payment_status' => 'pending',
                'paid_ratio' => 0,
                'terms' => 'credito_30',
                'items' => ['banana' => 70, 'avocado' => 35, 'tomato' => 80, 'lettuce' => 50],
            ],
        ];

        $events = [];

        foreach ($purchases as $index => $data) {
            $lineData = $this->purchaseLines($data['items'], $products);
            $paidAmount = (int) round($lineData['total'] * $data['paid_ratio']);
            $balance = $lineData['total'] - $paidAmount;

            $purchase = PurchaseOrder::query()->updateOrCreate(
                ['purchase_number' => $data['number']],
                [
                    'company_id' => $companyId,
                    'supplier_id' => $supplier->id,
                    'user_id' => $userId,
                    'warehouse_id' => $warehouseId,
                    'document_type' => 'factura',
                    'serie' => 'OCFM',
                    'correlative' => str_pad((string) ($index + 1), 8, '0', STR_PAD_LEFT),
                    'purchase_date' => $data['date'],
                    'expected_delivery_date' => $data['date']->addDays(2),
                    'delivery_date' => $data['status'] === 'received' ? $data['date']->addDays(1) : null,
                    'payment_status' => $data['payment_status'],
                    'payment_terms' => $data['terms'],
                    'subtotal' => $lineData['subtotal'],
                    'discount_amount' => 0,
                    'tax_rate' => self::TAX_RATE,
                    'tax_amount' => $lineData['tax'],
                    'shipping_cost' => 0,
                    'total' => $lineData['total'],
                    'paid_amount' => $paidAmount,
                    'balance' => $balance,
                    'notes' => 'Datos demostrativos FreshMarket para reportes.',
                    'status' => $data['status'],
                ],
            );

            $items = [];
            foreach ($lineData['lines'] as $line) {
                $items[$line['key']] = PurchaseOrderItem::query()->updateOrCreate(
                    ['purchase_order_id' => $purchase->id, 'product_id' => $line['product']->id],
                    [
                        'description' => $line['product']->name,
                        'quantity' => $line['quantity'],
                        'received_quantity' => $data['status'] === 'received' ? $line['quantity'] : 0,
                        'unit_price' => $line['unit_price'],
                        'discount_percent' => 0,
                        'discount_amount' => 0,
                        'tax_rate' => self::TAX_RATE,
                        'tax_amount' => $line['tax'],
                        'subtotal' => $line['subtotal'],
                        'total' => $line['total'],
                    ],
                );
            }

            if ($data['status'] === 'received') {
                $receptionDate = $data['date']->addDays(1);
                $reception = Reception::query()->updateOrCreate(
                    ['reception_number' => 'FM-REC-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                    [
                        'company_id' => $companyId,
                        'purchase_order_id' => $purchase->id,
                        'warehouse_id' => $warehouseId,
                        'user_id' => $userId,
                        'reception_date' => $receptionDate,
                        'received_by' => 'Administrador FreshMarket',
                        'notes' => 'Recepción completa de mercadería demo.',
                        'status' => 'completed',
                    ],
                );

                foreach ($lineData['lines'] as $line) {
                    ReceptionItem::query()->updateOrCreate(
                        ['reception_id' => $reception->id, 'product_id' => $line['product']->id],
                        [
                            'purchase_order_item_id' => $items[$line['key']]->id,
                            'quantity_ordered' => $line['quantity'],
                            'quantity_received' => $line['quantity'],
                            'notes' => 'Mercadería recibida conforme.',
                        ],
                    );

                    $events[] = [
                        'date' => $receptionDate,
                        'product' => $line['product'],
                        'type' => 'compra',
                        'quantity' => $line['quantity'],
                        'cost' => $line['unit_price'],
                        'reference' => $data['number'],
                        'notes' => 'Ingreso por recepción '.$reception->reception_number,
                    ];
                }
            }

            $dueDate = $data['date']->addDays($data['terms'] === 'credito_15' ? 15 : 30);
            $accountPayable = AccountPayable::query()->updateOrCreate(
                ['account_number' => 'FM-CXP-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'company_id' => $companyId,
                    'supplier_id' => $supplier->id,
                    'purchase_order_id' => $purchase->id,
                    'user_id' => $userId,
                    'document_type' => 'factura',
                    'document_number' => $data['number'],
                    'issue_date' => $data['date'],
                    'due_date' => $dueDate,
                    'original_amount' => $lineData['total'],
                    'paid_amount' => $paidAmount,
                    'balance' => $balance,
                    'payment_status' => $balance === 0
                        ? 'paid'
                        : ($paidAmount > 0 ? 'partial' : ($dueDate->isPast() ? 'overdue' : 'pending')),
                    'notes' => 'Cuenta por pagar demostrativa FreshMarket.',
                    'status' => 'active',
                ],
            );

            if ($paidAmount > 0) {
                AccountPayablePayment::query()->updateOrCreate(
                    ['payment_number' => 'FM-PROV-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                    [
                        'account_payable_id' => $accountPayable->id,
                        'user_id' => $userId,
                        'payment_date' => $data['date']->addDays(5),
                        'amount' => $paidAmount,
                        'payment_method' => 'transferencia',
                        'reference' => 'TR-FM-PROV-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                        'notes' => 'Pago demostrativo a proveedor.',
                    ],
                );
            }
        }

        return $events;
    }

    /**
     * @param  array<string, Customer>  $customers
     * @param  array<string, Product>  $products
     * @return array<int, array<string, mixed>>
     */
    private function seedSales(
        int $companyId,
        int $userId,
        array $customers,
        array $products,
    ): array {
        $now = CarbonImmutable::now();
        $previousMonth = $now->subMonthNoOverflow()->startOfMonth();
        $currentMonth = $now->startOfMonth();

        $sales = [
            ['customer' => 'restaurant', 'date' => $previousMonth->addDays(7), 'paid_ratio' => 1, 'items' => ['apple' => 20, 'banana' => 20, 'orange' => 15, 'avocado' => 8, 'potato' => 30, 'onion' => 15]],
            ['customer' => 'maria', 'date' => $previousMonth->addDays(13), 'paid_ratio' => 1, 'items' => ['apple' => 3, 'banana' => 4, 'orange' => 4, 'potato' => 5, 'onion' => 3]],
            ['customer' => 'store', 'date' => $previousMonth->addDays(20), 'paid_ratio' => 0.5, 'items' => ['apple' => 15, 'banana' => 20, 'orange' => 20, 'avocado' => 7, 'potato' => 30, 'onion' => 20]],
            ['customer' => 'coffee', 'date' => $previousMonth->addDays(25), 'paid_ratio' => 1, 'items' => ['apple' => 8, 'banana' => 12, 'orange' => 10, 'potato' => 5]],
            ['customer' => 'restaurant', 'date' => $currentMonth->addDays(5), 'paid_ratio' => 0.45, 'items' => ['tomato' => 25, 'lettuce' => 15, 'avocado' => 12, 'onion' => 10, 'potato' => 20]],
            ['customer' => 'maria', 'date' => $currentMonth->addDays(9), 'paid_ratio' => 1, 'items' => ['apple' => 4, 'banana' => 5, 'orange' => 4, 'tomato' => 3, 'lettuce' => 2]],
            ['customer' => 'store', 'date' => $currentMonth->addDays(13), 'paid_ratio' => 0, 'items' => ['apple' => 20, 'banana' => 25, 'orange' => 18, 'avocado' => 10, 'tomato' => 15, 'potato' => 30, 'onion' => 20, 'lettuce' => 10]],
            ['customer' => 'coffee', 'date' => $currentMonth->addDays(17), 'paid_ratio' => 1, 'items' => ['apple' => 12, 'banana' => 15, 'orange' => 10, 'avocado' => 4]],
            ['customer' => 'juan', 'date' => $currentMonth->addDays(21), 'paid_ratio' => 1, 'items' => ['apple' => 3, 'banana' => 4, 'orange' => 5, 'tomato' => 2, 'potato' => 5, 'onion' => 3, 'lettuce' => 2]],
            ['customer' => 'restaurant', 'date' => $currentMonth->addDays(25), 'paid_ratio' => 0, 'items' => ['banana' => 6, 'avocado' => 8, 'tomato' => 18, 'potato' => 20, 'onion' => 12, 'lettuce' => 12]],
        ];

        $events = [];

        foreach ($sales as $index => $data) {
            $number = 'FM-VTA-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);
            $lineData = $this->saleLines($data['items'], $products);
            $paidAmount = (int) round($lineData['total'] * $data['paid_ratio']);
            $balance = $lineData['total'] - $paidAmount;
            $dueDate = $data['date']->addDays(15);
            $paymentStatus = $balance === 0
                ? 'paid'
                : ($paidAmount > 0 ? 'partial' : ($dueDate->isPast() ? 'overdue' : 'pending'));

            $sale = Sale::query()->updateOrCreate(
                ['sale_number' => $number],
                [
                    'company_id' => $companyId,
                    'customer_id' => $customers[$data['customer']]->id,
                    'user_id' => $userId,
                    'quotation_id' => null,
                    'document_type' => $customers[$data['customer']]->type === 'empresa' ? 'factura' : 'boleta',
                    'serie' => $customers[$data['customer']]->type === 'empresa' ? 'F001' : 'B001',
                    'correlative' => str_pad((string) ($index + 1), 8, '0', STR_PAD_LEFT),
                    'sale_date' => $data['date'],
                    'due_date' => $balance > 0 ? $dueDate : null,
                    'payment_status' => $paymentStatus,
                    'subtotal' => $lineData['subtotal'],
                    'discount_amount' => 0,
                    'tax_rate' => self::TAX_RATE,
                    'tax_amount' => $lineData['tax'],
                    'total' => $lineData['total'],
                    'paid_amount' => $paidAmount,
                    'balance' => $balance,
                    'notes' => 'Venta demostrativa FreshMarket para reportes.',
                    'status' => 'confirmed',
                ],
            );

            foreach ($lineData['lines'] as $line) {
                SaleItem::query()->updateOrCreate(
                    ['sale_id' => $sale->id, 'product_id' => $line['product']->id],
                    [
                        'quotation_id' => null,
                        'product_name' => $line['product']->name,
                        'product_sku' => $line['product']->sku,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'discount_percentage' => 0,
                        'discount_amount' => 0,
                        'subtotal' => $line['subtotal'],
                        'tax_amount' => $line['tax'],
                        'total' => $line['total'],
                        'notes' => null,
                    ],
                );

                $events[] = [
                    'date' => $data['date'],
                    'product' => $line['product'],
                    'type' => 'venta',
                    'quantity' => $line['quantity'],
                    'cost' => $line['product']->cost_price,
                    'reference' => $number,
                    'notes' => 'Salida por venta a '.$customers[$data['customer']]->name,
                ];
            }

            if ($paidAmount > 0) {
                Payment::query()->updateOrCreate(
                    ['payment_number' => 'FM-COBRO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                    [
                        'company_id' => $companyId,
                        'sale_id' => $sale->id,
                        'user_id' => $userId,
                        'payment_date' => $data['date'],
                        'payment_method' => $index % 3 === 0 ? 'transferencia' : ($index % 3 === 1 ? 'tarjeta' : 'efectivo'),
                        'amount' => $paidAmount,
                        'reference' => 'PAGO-'.$number,
                        'notes' => 'Cobro demostrativo FreshMarket.',
                    ],
                );
            }
        }

        return $events;
    }

    /**
     * @param  array<string, Product>  $products
     * @param  array<int, array<string, mixed>>  $events
     */
    private function seedInventory(
        int $userId,
        int $warehouseId,
        array $products,
        array $events,
    ): void {
        $productIds = collect($products)->pluck('id');

        InventoryMovement::query()
            ->whereIn('product_id', $productIds)
            ->where('warehouse_id', $warehouseId)
            ->where('reference', 'like', 'FM-%')
            ->delete();

        usort(
            $events,
            fn (array $a, array $b): int => $a['date']->getTimestamp() <=> $b['date']->getTimestamp(),
        );

        $runningStock = array_fill_keys(array_keys($products), 0);
        $keyByProductId = collect($products)->mapWithKeys(fn (Product $product, string $key) => [$product->id => $key]);

        foreach ($events as $event) {
            $key = $keyByProductId[$event['product']->id];
            $previousStock = $runningStock[$key];
            $isEntry = $event['type'] === 'compra';
            $newStock = $isEntry
                ? $previousStock + $event['quantity']
                : $previousStock - $event['quantity'];

            $movement = InventoryMovement::query()->create([
                'product_id' => $event['product']->id,
                'warehouse_id' => $warehouseId,
                'user_id' => $userId,
                'type' => $event['type'],
                'quantity' => $event['quantity'],
                'previous_stock' => $previousStock,
                'new_stock' => $newStock,
                'cost' => $event['cost'],
                'reference' => $event['reference'],
                'notes' => $event['notes'],
            ]);

            $movement->timestamps = false;
            $movement->forceFill([
                'created_at' => $event['date'],
                'updated_at' => $event['date'],
            ])->saveQuietly();

            $runningStock[$key] = $newStock;
        }

        foreach ($products as $key => $product) {
            ProductStock::query()->updateOrCreate(
                ['product_id' => $product->id, 'warehouse_id' => $warehouseId],
                ['quantity' => $runningStock[$key], 'reserved' => 0],
            );
        }
    }

    /**
     * @param  array<string, Customer>  $customers
     */
    private function refreshBalances(array $customers, Supplier $supplier): void
    {
        foreach ($customers as $customer) {
            $customer->update([
                'current_balance' => Sale::query()
                    ->where('customer_id', $customer->id)
                    ->where('status', 'confirmed')
                    ->sum('balance'),
            ]);
        }

        $supplier->update([
            'current_balance' => AccountPayable::query()
                ->where('supplier_id', $supplier->id)
                ->where('status', 'active')
                ->sum('balance'),
        ]);
    }

    private function seedActivity(int $companyId, int $userId): void
    {
        ActivityLog::query()
            ->where('company_id', $companyId)
            ->where('description', 'like', '[DEMO FreshMarket]%')
            ->delete();

        foreach ([
            ['module' => 'products', 'action' => 'created', 'description' => '[DEMO FreshMarket] Catálogo de frutas y verduras actualizado.'],
            ['module' => 'purchases', 'action' => 'created', 'description' => '[DEMO FreshMarket] Orden de compra recibida en bodega.'],
            ['module' => 'inventory', 'action' => 'updated', 'description' => '[DEMO FreshMarket] Stock de productos conciliado.'],
            ['module' => 'sales', 'action' => 'created', 'description' => '[DEMO FreshMarket] Venta registrada a cliente frecuente.'],
            ['module' => 'payments', 'action' => 'created', 'description' => '[DEMO FreshMarket] Cobro de venta ingresado.'],
        ] as $offset => $activity) {
            $log = ActivityLog::query()->create([
                'company_id' => $companyId,
                'user_id' => $userId,
                ...$activity,
                'old_values' => null,
                'new_values' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'FreshMarket demo seeder',
            ]);

            $date = CarbonImmutable::now()->subDays(4 - $offset);
            $log->timestamps = false;
            $log->forceFill(['created_at' => $date, 'updated_at' => $date])->saveQuietly();
        }
    }

    /**
     * @param  array<string, int>  $items
     * @param  array<string, Product>  $products
     * @return array{lines: array<int, array<string, mixed>>, subtotal: int, tax: int, total: int}
     */
    private function purchaseLines(array $items, array $products): array
    {
        return $this->calculateLines($items, $products, 'cost_price');
    }

    /**
     * @param  array<string, int>  $items
     * @param  array<string, Product>  $products
     * @return array{lines: array<int, array<string, mixed>>, subtotal: int, tax: int, total: int}
     */
    private function saleLines(array $items, array $products): array
    {
        return $this->calculateLines($items, $products, 'sale_price');
    }

    /**
     * @param  array<string, int>  $items
     * @param  array<string, Product>  $products
     * @return array{lines: array<int, array<string, mixed>>, subtotal: int, tax: int, total: int}
     */
    private function calculateLines(array $items, array $products, string $priceField): array
    {
        $lines = [];
        $subtotal = 0;
        $tax = 0;

        foreach ($items as $key => $quantity) {
            $product = $products[$key];
            $unitPrice = (int) $product->{$priceField};
            $lineSubtotal = $unitPrice * $quantity;
            $lineTax = (int) round($lineSubtotal * self::TAX_RATE / 100);

            $lines[] = [
                'key' => $key,
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $lineSubtotal,
                'tax' => $lineTax,
                'total' => $lineSubtotal + $lineTax,
            ];

            $subtotal += $lineSubtotal;
            $tax += $lineTax;
        }

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
        ];
    }
}
