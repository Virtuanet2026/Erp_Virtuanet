<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PaymentPredictionController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\AccountPayableController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AIAssistantController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    // Usuarios (con permisos)
    Route::middleware('permission:users.view')->group(function () {
        Route::resource('users', UserController::class);
    });
    
    // Roles (con permisos)
    Route::middleware('permission:roles.view')->group(function () {
        Route::resource('roles', RoleController::class);
    });

    // Clientes (CRM)
    Route::resource('customers', CustomerController::class);
    Route::post('customers/{customer}/notes', [CustomerController::class, 'addNote'])->name('customers.notes.store');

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

    // Cotizaciones
    Route::resource('quotations', QuotationController::class);
    Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convertToSale'])->name('quotations.convert');
    Route::patch('quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.status');

    // Ventas
    Route::resource('sales', SaleController::class);
    Route::post('sales/{sale}/payments', [SaleController::class, 'addPayment'])->name('sales.payments.store');
    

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
        Route::get('/purchases/pdf', [ReportController::class, 'exportPurchasesPDF'])->name('purchases.pdf');
        Route::get('/inventory/pdf', [ReportController::class, 'exportInventoryPDF'])->name('inventory.pdf');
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

    // AI Assistant (Chat con IA) - requiere autenticación
    Route::post('/ai/chat', [AIAssistantController::class, 'chat'])
        ->middleware('throttle:20,1')
        ->name('ai.chat');

    // IA-010: Score de riesgo de pago por cliente
    Route::post('/customers/{customer}/analyze-risk', [PaymentPredictionController::class, 'analyzeCustomer'])
        ->name('customers.analyze-risk');
    Route::get('/payment-risk/pending-invoices', [PaymentPredictionController::class, 'pendingInvoicesRisk'])
        ->name('payment-risk.pending');
});

require __DIR__.'/auth.php';


 
