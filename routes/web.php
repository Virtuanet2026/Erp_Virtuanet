<?php

use App\Http\Controllers\AccountPayableController;
use App\Http\Controllers\CashClosureController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CreditLineController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryGeocodingController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : Inertia::render('Welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Usuarios (con permisos)
    Route::get('users', [UserController::class, 'index'])
        ->middleware('permission:users.view')
        ->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])
        ->middleware('permission:users.create')
        ->name('users.create');
    Route::post('users', [UserController::class, 'store'])
        ->middleware('permission:users.create')
        ->name('users.store');
    Route::get('users/{user}', [UserController::class, 'show'])
        ->middleware('permission:users.view')
        ->name('users.show');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('permission:users.edit')
        ->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('permission:users.edit')
        ->name('users.update');
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware('permission:users.delete')
        ->name('users.destroy');

    // Roles (con permisos)
    Route::middleware('permission:roles.view')->group(function () {
        Route::resource('roles', RoleController::class);
    });

    // Clientes (CRM)
    Route::resource('customers', CustomerController::class);
    Route::post('customers/{customer}/notes', [CustomerController::class, 'addNote'])->name('customers.notes.store');

    // Cobranza y líneas de crédito
    Route::prefix('collections')->name('collections.')->group(function () {
        Route::get('/', [CreditLineController::class, 'index'])
            ->middleware('permission:collections.view')
            ->name('index');
        Route::get('/create', [CreditLineController::class, 'create'])
            ->middleware('permission:collections.manage')
            ->name('create');
        Route::post('/', [CreditLineController::class, 'store'])
            ->middleware('permission:collections.manage')
            ->name('store');
        Route::get('/{customer}', [CreditLineController::class, 'show'])
            ->middleware('permission:collections.view')
            ->name('show');
        Route::get('/{customer}/edit', [CreditLineController::class, 'edit'])
            ->middleware('permission:collections.manage')
            ->name('edit');
        Route::put('/{customer}', [CreditLineController::class, 'update'])
            ->middleware('permission:collections.manage')
            ->name('update');
        Route::delete('/{customer}', [CreditLineController::class, 'destroy'])
            ->middleware('permission:collections.manage')
            ->name('destroy');
    });

    Route::get('delivery/geocode', DeliveryGeocodingController::class)
        ->middleware('throttle:30,1')
        ->name('delivery.geocode');

    // Productos e Inventario
    Route::get('products/search', [SaleController::class, 'searchProducts'])->name('products.search');
    Route::resource('products', ProductController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('warehouses', WarehouseController::class);

    // Movimientos de Inventario
    Route::get('inventory/movements', [InventoryController::class, 'index'])->name('inventory.movements');
    Route::get('inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::post('inventory/adjust', [InventoryController::class, 'storeAdjustment'])->name('inventory.adjust.store');
    Route::get('inventory/transfer', [InventoryController::class, 'transfer'])->name('inventory.transfer');
    Route::post('inventory/transfer', [InventoryController::class, 'storeTransfer'])->name('inventory.transfer.store');

    // Impresión (PDF y tickets térmicos con vista previa)
    Route::get('sales/{sale}/pdf', [PrintController::class, 'salePdf'])->name('sales.pdf');
    Route::get('sales/{sale}/ticket', [PrintController::class, 'saleTicket'])->name('sales.ticket');
    Route::get('quotations/{quotation}/pdf', [PrintController::class, 'quotationPdf'])->name('quotations.pdf');

    // Cotizaciones
    Route::resource('quotations', QuotationController::class);
    Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('quotations.convert');
    Route::patch('quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.status');

    // Ventas
    Route::resource('sales', SaleController::class);
    Route::post('sales/{sale}/payments', [SaleController::class, 'addPayment'])->name('sales.payments.store');

    // Cierres diarios de caja
    Route::prefix('cash-closures')->name('cash-closures.')->group(function () {
        Route::get('/', [CashClosureController::class, 'index'])
            ->middleware('permission:cash_closures.view')
            ->name('index');
        Route::post('/', [CashClosureController::class, 'store'])
            ->middleware('permission:cash_closures.create')
            ->name('store');
        Route::get('/{cashClosure}/pdf', [CashClosureController::class, 'pdf'])
            ->middleware('permission:cash_closures.export')
            ->name('pdf');
        Route::get('/{cashClosure}/ticket', [CashClosureController::class, 'ticket'])
            ->middleware('permission:cash_closures.export')
            ->name('ticket');
        Route::get('/{cashClosure}/excel', [CashClosureController::class, 'excel'])
            ->middleware('permission:cash_closures.export')
            ->name('excel');
    });

    // Proveedores (Compras)
    Route::resource('suppliers', SupplierController::class);
    Route::get('suppliers/{supplier}/history', [SupplierController::class, 'history'])->name('suppliers.history');

    // Órdenes de Compra
    Route::resource('purchase-orders', PurchaseOrderController::class);
    Route::post('purchase-orders/{purchaseOrder}/confirm', [PurchaseOrderController::class, 'confirm'])->name('purchase-orders.confirm');
    Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');

    // Recepciones de Mercancía
    Route::resource('receptions', ReceptionController::class)->except(['update', 'edit']);

    // Gastos
    Route::resource('expenses', ExpenseController::class);
    Route::post('expenses/{expense}/cancel', [ExpenseController::class, 'cancel'])->name('expenses.cancel');

    // Cuentas por Pagar
    Route::resource('accounts-payable', AccountPayableController::class);
    Route::post('accounts-payable/{accountPayable}/payments', [AccountPayableController::class, 'addPayment'])->name('accounts-payable.payments.store');
    Route::post('accounts-payable/{accountPayable}/cancel', [AccountPayableController::class, 'cancel'])->name('accounts-payable.cancel');

    // Reportes
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/purchases', [ReportController::class, 'purchases'])->name('purchases');
        Route::get('/inventory', [ReportController::class, 'inventory'])->name('inventory');
        Route::get('/kardex', [ReportController::class, 'kardex'])->name('kardex');
        Route::get('/profitability', [ReportController::class, 'profitability'])->name('profitability');
        Route::get('/accounts-receivable', [ReportController::class, 'accountsReceivable'])->name('accounts-receivable');
        Route::get('/accounts-payable', [ReportController::class, 'accountsPayable'])->name('accounts-payable');
        Route::get('/sales/pdf', [ReportController::class, 'exportSalesPDF'])->name('sales.pdf');
        Route::get('/sales/excel', [ReportController::class, 'exportSalesExcel'])->name('sales.excel');
        Route::get('/purchases/pdf', [ReportController::class, 'exportPurchasesPDF'])->name('purchases.pdf');
        Route::get('/purchases/excel', [ReportController::class, 'exportPurchasesExcel'])->name('purchases.excel');
        Route::get('/inventory/pdf', [ReportController::class, 'exportInventoryPDF'])->name('inventory.pdf');
        Route::get('/inventory/excel', [ReportController::class, 'exportInventoryExcel'])->name('inventory.excel');
        Route::get('/kardex/pdf', [ReportController::class, 'exportKardexPDF'])->name('kardex.pdf');
        Route::get('/kardex/excel', [ReportController::class, 'exportKardexExcel'])->name('kardex.excel');
        Route::get('/profitability/pdf', [ReportController::class, 'exportProfitabilityPDF'])->name('profitability.pdf');
        Route::get('/profitability/excel', [ReportController::class, 'exportProfitabilityExcel'])->name('profitability.excel');
        Route::get('/accounts-receivable/pdf', [ReportController::class, 'exportAccountsReceivablePDF'])->name('accounts-receivable.pdf');
        Route::get('/accounts-receivable/excel', [ReportController::class, 'exportAccountsReceivableExcel'])->name('accounts-receivable.excel');
        Route::get('/accounts-payable/pdf', [ReportController::class, 'exportAccountsPayablePDF'])->name('accounts-payable.pdf');
        Route::get('/accounts-payable/excel', [ReportController::class, 'exportAccountsPayableExcel'])->name('accounts-payable.excel');
    });

    // Notificaciones
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'indexPage'])->name('page');
        Route::get('/api', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread', [NotificationController::class, 'unread'])->name('unread');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
    });

    // Configuración
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::post('/update', [SettingController::class, 'update'])->name('update');
        Route::post('/upload-logo', [SettingController::class, 'uploadLogo'])->name('upload-logo');
        Route::post('/exchange-rate', [SettingController::class, 'updateExchangeRate'])->name('exchange-rate');
        Route::post('/backup', [SettingController::class, 'createBackup'])->name('backup');
        Route::get('/backups', [SettingController::class, 'listBackups'])->name('backups');
        Route::get('/backups/{filename}', [SettingController::class, 'downloadBackup'])->name('backup.download');
    });
});

require __DIR__.'/auth.php';
