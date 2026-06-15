<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BusinessLocationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\ProductTypeController;
use App\Http\Controllers\BulkPurchaseController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\CounterController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductMasterController;
use App\Http\Controllers\DailyRateController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\DesignTypeController;
use App\Http\Controllers\GoldSchemeController;
use App\Http\Controllers\CustomerSchemeController;
use App\Http\Controllers\OldJewelleryBagController;
use App\Http\Controllers\CustomerAdvanceController;
use App\Http\Controllers\CustomerLedgerController;

use App\Http\Controllers\BusinessSettingController;
use Illuminate\Support\Facades\File;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ProductItemsController;
use App\Http\Controllers\TagManagementController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\ProductSubTypeController;
use App\Http\Controllers\OldJewelleryController;
use App\Http\Controllers\OrnamentPoolController;

Route::get('/', fn() => redirect()->route('login'));

// Auth Routes
Route::get('/login',  [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout',[LoginController::class, 'logout'])->name('logout');

// Protected
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('users', UserController::class);
    Route::resource('business-locations', BusinessLocationController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('permissions', PermissionController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::prefix('contacts')->name('contacts.')->group(function () {

    // Standard resource routes
    Route::get('/',            [ContactController::class, 'index'])   ->name('index');
    Route::get('/create',      [ContactController::class, 'create'])  ->name('create');
    Route::post('/',           [ContactController::class, 'store'])   ->name('store');
    Route::get('/{contact}',   [ContactController::class, 'show'])    ->name('show');
    Route::get('/{contact}/edit',   [ContactController::class, 'edit'])   ->name('edit');
    Route::put('/{contact}',        [ContactController::class, 'update']) ->name('update');
    Route::delete('/{contact}',     [ContactController::class, 'destroy'])->name('destroy');
        Route::get('/{contact}/ledger', [ContactController::class, 'customerLedger'])->name('customer-ledger');
Route::get('/{contact}/supplier-ledger', [ContactController::class, 'supplierLedger'])->name('supplier-ledger');
    // ── Filtered views ───────────────────────────────────────────────
    // /contacts/customers  → only customer + both types
    Route::get('/filter/customers', [ContactController::class, 'customers'])->name('customers');

    // /contacts/suppliers  → only supplier type
    Route::get('/filter/suppliers', [ContactController::class, 'suppliers'])->name('suppliers');
});

Route::get('contacts/{contact}/json', [ContactController::class, 'json'])
     ->name('contacts.json');

     // web.php
Route::post('sales/{sale}/link-customer', [ContactController::class, 'linkCustomer']);

 Route::resource('product-categories', ProductCategoryController::class);

    // Extra: toggle active/inactive via AJAX
    Route::patch('product-categories/{productCategory}/toggle-status',
        [ProductCategoryController::class, 'toggleStatus']
    )->name('product-categories.toggle-status');

    // Units
Route::resource('units', UnitController::class);
Route::patch('units/{unit}/toggle-status', [UnitController::class, 'toggleStatus'])->name('units.toggle-status');

// Product Types
Route::resource('product-types', ProductTypeController::class);
Route::patch('product-types/{productType}/toggle-status', [ProductTypeController::class, 'toggleStatus'])->name('product-types.toggle-status');

    Route::get('purchases/huid-check', [BulkPurchaseController::class, 'huidCheck'])->name('purchases.huid.check');
  // ── Bulk Purchase CRUD ─────────────────────────────────────
    Route::get   ('purchases',                [BulkPurchaseController::class, 'index'])       ->name('purchases.index');
    Route::get   ('purchases/create',         [BulkPurchaseController::class, 'create'])      ->name('purchases.create');
    Route::post  ('purchases',                [BulkPurchaseController::class, 'store'])       ->name('purchases.store');
    Route::get   ('purchases/{purchase}',     [BulkPurchaseController::class, 'show'])        ->name('purchases.show');
    Route::get   ('purchases/{purchase}/edit',[BulkPurchaseController::class, 'edit'])        ->name('purchases.edit');
    Route::put   ('purchases/{purchase}',     [BulkPurchaseController::class, 'update'])      ->name('purchases.update');
    Route::delete('purchases/{purchase}',     [BulkPurchaseController::class, 'destroy'])     ->name('purchases.destroy');

    // ── Split to Karigar ───────────────────────────────────────
    Route::get ('purchases/{purchase}/split', [BulkPurchaseController::class, 'splitCreate']) ->name('purchases.split.create');
    Route::post('purchases/{purchase}/split', [BulkPurchaseController::class, 'splitStore'])  ->name('purchases.split.store');

    // ── Karigar Return → Auto Stock ────────────────────────────
    Route::post('purchases/splits/{split}/return', [BulkPurchaseController::class, 'returnStore'])->name('purchases.return.store');


    Route::get ('labels',         [LabelController::class, 'index'])  ->name('labels.index');
    Route::get ('labels/search',  [LabelController::class, 'search']) ->name('labels.search');
    Route::post('labels/preview', [LabelController::class, 'preview'])->name('labels.preview');
    Route::get ('pos',              [PosController::class, 'create'])      ->name('pos.create');
    Route::post('pos',              [PosController::class, 'store'])       ->name('pos.store');
    Route::get ('pos/list',         [PosController::class, 'index'])       ->name('pos.index');
    Route::get ('pos/search',       [PosController::class, 'searchProduct'])->name('pos.search');
    Route::get ('pos/by-category',  [PosController::class, 'byCategory']) ->name('pos.byCategory');
    Route::get ('pos/{sale}',       [PosController::class, 'show'])        ->name('pos.show');
    Route::get ('pos/{sale}/invoice',[PosController::class, 'show'])       ->name('pos.invoice');
    Route::resource('products', ProductController::class);
Route::patch('products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
 Route::get('/product-items/print-report', [ProductItemsController::class, 'printReport'])->name('product-items.print-report');

Route::resource('counters', CounterController::class);
Route::patch('counters/{counter}/toggle-status', 
    [CounterController::class, 'toggleStatus'])
    ->name('counters.toggle-status');
Route::get('/product-master/{productMaster}/edit-data', [ProductMasterController::class, 'editData'])
     ->name('product-master.edit-data');

     Route::resource('product-master', ProductMasterController::class);
    Route::patch('product-master/{productMaster}/toggle-status', [ProductMasterController::class, 'toggleStatus'])
         ->name('product-master.toggle-status');


Route::prefix('daily-rates')->name('daily-rates.')->middleware(['auth'])->group(function () {
    Route::get('/',              [DailyRateController::class, 'index'])        ->name('index');
    Route::get('/create',        [DailyRateController::class, 'create'])       ->name('create');
    Route::post('/',             [DailyRateController::class, 'store'])        ->name('store');
    Route::get('/{dailyRate}',   [DailyRateController::class, 'show'])         ->name('show');
    Route::get('/{dailyRate}/edit', [DailyRateController::class, 'edit'])      ->name('edit');
    Route::put('/{dailyRate}',   [DailyRateController::class, 'update'])       ->name('update');
    Route::delete('/{dailyRate}',[DailyRateController::class, 'destroy'])      ->name('destroy');
    Route::patch('/{dailyRate}/toggle-status', [DailyRateController::class, 'toggleStatus'])->name('toggle-status');
});

Route::get('product-items/export-tagwise-excel', [ProductItemsController::class, 'exportTagwiseExcel'])
    ->name('product-items.export-tagwise-excel');
Route::prefix('old-jewellery')->name('old-jewellery.')->group(function () {
    Route::get('/',                                    [OldJewelleryController::class, 'index'])         ->name('index');
    Route::post('/',                                   [OldJewelleryController::class, 'store'])         ->name('store');
    Route::put('/{oldJewelleryItem}',                  [OldJewelleryController::class, 'update'])        ->name('update');
    Route::delete('/{oldJewelleryItem}',               [OldJewelleryController::class, 'destroy'])       ->name('destroy');
    Route::get('/next-item-no',                        [OldJewelleryController::class, 'nextItemNo'])    ->name('next-item-no');
    Route::patch('/{oldJewelleryItem}/mark-melted',    [OldJewelleryController::class, 'markMelted'])   ->name('mark-melted');
});
Route::get('purchases/{purchase}/tags', [BulkPurchaseController::class, 'tags'])->name('purchases.tags');
Route::prefix('sales')->name('sales.')->group(function () {
    Route::get('/',              [SaleController::class, 'index'])->name('index');
    Route::get('/create',        [SaleController::class, 'create'])->name('create');
    Route::post('/',             [SaleController::class, 'store'])->name('store');
    Route::get('/{sale}',        [SaleController::class, 'show'])->name('show');
    Route::delete('/{sale}',     [SaleController::class, 'destroy'])->name('destroy');

    // AJAX endpoints
    Route::get('/stock/search',  [SaleController::class, 'searchStock'])->name('searchStock');
    Route::get('/rates/daily',   [SaleController::class, 'getDailyRate'])->name('dailyRate');
    Route::get('/{sale}/invoice',    [SaleController::class, 'invoice'])->name('invoice');


    
      Route::get('/{sale}/edit',       [SaleController::class, 'edit'])->name('edit');       // ✅ added
    Route::put('/{sale}',            [SaleController::class, 'update'])->name('update'); 
    
});
Route::get('/api/customer-schemes', [SaleController::class, 'getCustomerSchemes']);

Route::prefix('quotations')->name('quotations.')->group(function () {
    Route::get('/',                      [QuotationController::class, 'index'])->name('index');
    Route::get('/create',                [QuotationController::class, 'create'])->name('create');
    Route::post('/',                     [QuotationController::class, 'store'])->name('store');
    Route::get('/{quotation}',           [QuotationController::class, 'show'])->name('show');
    Route::get('/{quotation}/edit',      [QuotationController::class, 'edit'])->name('edit');
    Route::put('/{quotation}',           [QuotationController::class, 'update'])->name('update');
    Route::delete('/{quotation}',        [QuotationController::class, 'destroy'])->name('destroy');
    Route::patch('/{quotation}/status',  [QuotationController::class, 'updateStatus'])->name('status');
    Route::post('/{quotation}/convert',  [QuotationController::class, 'convertToSale'])->name('convert');

    // AJAX stock search (reuses same stock logic)
    Route::get('/stock/search',          [QuotationController::class, 'searchStock'])->name('searchStock');
  
});
// Make sure this is GET, not POST
Route::get('tag-management/sub-types', [TagManagementController::class, 'subTypes'])
     ->name('tag-management.sub-types');
Route::prefix('tag-management')->name('tag-management.')->group(function () {
    Route::get('/',                    [App\Http\Controllers\TagManagementController::class, 'index'])->name('index');
    Route::get('/{stockItem}/edit',    [App\Http\Controllers\TagManagementController::class, 'edit'])->name('edit');
    Route::put('/{stockItem}',         [App\Http\Controllers\TagManagementController::class, 'update'])->name('update');
    Route::post('/reprint',            [App\Http\Controllers\TagManagementController::class, 'reprint'])->name('reprint');
    Route::get('/{stockItem}/reprint', [App\Http\Controllers\TagManagementController::class, 'reprintSingle'])->name('reprint.single');

    Route::get('/{stockItem}/convert-pool-info', [TagManagementController::class, 'convertPoolInfo'])
    ->name('tag-management.convert-pool-info');
 
Route::post('/{stockItem}/convert-to-pool',  [TagManagementController::class, 'convertToPool'])
    ->name('tag-management.convert-to-pool');
});




Route::prefix('ornament-pool')->name('ornament-pool.')->group(function () {
    Route::get('/',            [OrnamentPoolController::class, 'index'])   ->name('index');
    Route::get('/use/{pool}',  [OrnamentPoolController::class, 'useForm']) ->name('use');
    Route::post('/use/{pool}', [OrnamentPoolController::class, 'useStore'])->name('use.store');
});
// In routes/web.php
Route::get('/product-sub-types', function (\Illuminate\Http\Request $request) {
    $subTypes = \App\Models\ProductSubType::active()
        ->ordered()
        ->when($request->type_id, fn($q) => $q->where('product_type_id', $request->type_id))
        ->get(['id', 'sub_type_name', 'sub_type_code']);
    return response()->json(['sub_types' => $subTypes]);
})->middleware('auth');

// ── Product Sub Types ────────────────────────────────────────
    Route::prefix('product-sub-types')->name('product-sub-types.')->group(function () {
 
        Route::get('/',                              [ProductSubTypeController::class, 'index'])        ->name('index');
        Route::post('/',                             [ProductSubTypeController::class, 'store'])        ->name('store');
        Route::get('/{productSubType}',              [ProductSubTypeController::class, 'show'])         ->name('show');
        Route::get('/{productSubType}/edit',         [ProductSubTypeController::class, 'edit'])         ->name('edit');
        Route::put('/{productSubType}',              [ProductSubTypeController::class, 'update'])       ->name('update');
        Route::delete('/{productSubType}',           [ProductSubTypeController::class, 'destroy'])      ->name('destroy');
        Route::patch('/{productSubType}/toggle-status', [ProductSubTypeController::class, 'toggleStatus'])->name('toggleStatus');
 
    });

Route::get('sale-returns/{return}/tags', [SaleReturnController::class, 'tags'])->name('sale-returns.tags');
  Route::get('quotations/{quotation}/print', [QuotationController::class, 'print'])
    ->name('quotations.print');
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/sales',    [ReportController::class, 'sales']   )->name('sales');
    Route::get('/purchase', [ReportController::class, 'purchase'])->name('purchase');
    Route::get('/stock',    [ReportController::class, 'stock']   )->name('stock');
    Route::get('/old-jewellery', [ReportController::class, 'oldJewellery'])->name('old_jewellery');
    Route::get('/bulk-purchase', [ReportController::class, 'bulkPurchase'])->name('bulk_purchase');
    Route::get('/customer-schemes', [ReportController::class, 'customerSchemes'])
    ->name('customer-schemes');
    Route::get('/day', [ReportController::class, 'dayReport'])->name('day_report');
    Route::get('/income-summary', [ReportController::class, 'incomeSummary'])
    ->name('income-summary');
    Route::get('/counter', [ReportController::class, 'counterReport'])
     ->name('counter_report');
     Route::get('/items', [ReportController::class, 'itemsReport'])->name('items');


      Route::get('/einvoice', [ReportController::class, 'einvoice'])->name('einvoice');

     // routes/web.php
Route::get('/sale-returns', [ReportController::class, 'saleReturns'])->name('sale-returns');
});

Route::prefix('sales-returns')->name('sale-returns.')->group(function () {
    Route::get('/',                       [SaleReturnController::class, 'index'])   ->name('index');
    Route::get('/create/{sale}',          [SaleReturnController::class, 'create'])  ->name('create');
    Route::post('/',                      [SaleReturnController::class, 'store'])   ->name('store');
    Route::get('/{return}',               [SaleReturnController::class, 'show'])    ->name('show');
    Route::get('/{return}/invoice',       [SaleReturnController::class, 'invoice']) ->name('invoice');
    Route::delete('/{return}',            [SaleReturnController::class, 'destroy']) ->name('destroy');
});

// routes/web.php
Route::post('sales/{sale}/generate-irn', [SaleController::class, 'generateIRN'])
    ->name('sales.generateIRN')
    ->middleware('auth');

Route::prefix('masters')->name('masters.')->group(function () {

    // Design Types
    Route::get ('design-types',                  [DesignTypeController::class, 'index'])        ->name('design-types.index');
    Route::post('design-types',                  [DesignTypeController::class, 'store'])        ->name('design-types.store');
    Route::get ('design-types/{designType}',     [DesignTypeController::class, 'show'])         ->name('design-types.show');
    Route::put ('design-types/{designType}',     [DesignTypeController::class, 'update'])       ->name('design-types.update');
    Route::delete('design-types/{designType}',   [DesignTypeController::class, 'destroy'])      ->name('design-types.destroy');
    Route::patch('design-types/{designType}/toggle-status', [DesignTypeController::class, 'toggleStatus'])->name('design-types.toggle-status');
    Route::get ('design-types-suggest-code',     [DesignTypeController::class, 'suggestCode'])  ->name('design-types.suggest-code');

});
Route::prefix('gold-schemes')->name('gold_schemes.')->group(function () {

    Route::get   ('/',            [GoldSchemeController::class, 'index'])        ->name('index');
    Route::post  ('/',            [GoldSchemeController::class, 'store'])        ->name('store');
    Route::get   ('/{goldScheme}',[GoldSchemeController::class, 'show'])         ->name('show');
    Route::put   ('/{goldScheme}',[GoldSchemeController::class, 'update'])       ->name('update');
    Route::delete('/{goldScheme}',[GoldSchemeController::class, 'destroy'])      ->name('destroy');
    Route::patch ('/{goldScheme}/toggle-status',[GoldSchemeController::class,'toggleStatus'])->name('toggle_status');

});
     
Route::get('/product-items/export-excel', [ProductItemsController::class, 'exportExcel'])->name('product-items.export-excel');
Route::get('/product-items/export-pdf',   [ProductItemsController::class, 'exportPdf'])->name('product-items.export-pdf');
Route::get('/product-items/export-tab-excel', [ProductItemsController::class, 'exportTabExcel'])->name('product-items.export-tab-excel');

Route::prefix('old-jewellery-bags')->name('old-jewellery-bags.')->middleware(['auth'])->group(function () {

    Route::get('/',                         [OldJewelleryBagController::class, 'index'])->name('index');
    Route::get('/create',                   [OldJewelleryBagController::class, 'create'])->name('create');
    Route::post('/',                        [OldJewelleryBagController::class, 'store'])->name('store');
    Route::get('/{oldJewelleryBag}',        [OldJewelleryBagController::class, 'show'])->name('show');

    // Actions
    Route::post('/{oldJewelleryBag}/seal',            [OldJewelleryBagController::class, 'seal'])->name('seal');
    Route::post('/{oldJewelleryBag}/reopen',          [OldJewelleryBagController::class, 'reopen'])->name('reopen');
    Route::post('/{oldJewelleryBag}/add-items',       [OldJewelleryBagController::class, 'addItems'])->name('add-items');
    Route::post('/{oldJewelleryBag}/remove-item',     [OldJewelleryBagController::class, 'removeItem'])->name('remove-item');

    // NEW: Supplier assign + challan
    Route::post('/{oldJewelleryBag}/assign-supplier', [OldJewelleryBagController::class, 'assignSupplier'])->name('assign-supplier');
    Route::get('/{oldJewelleryBag}/challan-pdf',      [OldJewelleryBagController::class, 'challanPdf'])->name('challan-pdf');
    Route::post('/{oldJewelleryBag}/mark-melted',     [OldJewelleryBagController::class, 'markMelted'])->name('mark-melted');
    Route::post('/{oldJewelleryBag}/melting-receipt', [OldJewelleryBagController::class, 'meltingReceipt'])->name('melting-receipt');
Route::get('/{oldJewelleryBag}/receipt-pdf',      [OldJewelleryBagController::class, 'receiptPdf'])->name('receipt-pdf');
Route::post('/{oldJewelleryBag}/assign-refining',      [OldJewelleryBagController::class, 'assignRefining'])->name('assign-refining');
Route::get('/{oldJewelleryBag}/refining-challan-pdf',  [OldJewelleryBagController::class, 'refiningChallanPdf'])->name('refining-challan-pdf');
Route::post('/{oldJewelleryBag}/mark-refined',         [OldJewelleryBagController::class, 'markRefined'])->name('mark-refined');
Route::get('/{oldJewelleryBag}/refining-receipt-pdf',  [OldJewelleryBagController::class, 'refiningReceiptPdf'])->name('refining-receipt-pdf');

    // Search
    Route::get('/api/search-unbagged',     [OldJewelleryBagController::class, 'searchUnbagged'])->name('search-unbagged');
});
// Delivery Challan for Manufacturing
Route::post('/old-jewellery-bags/{oldJewelleryBag}/mfg-challan',     [OldJewelleryBagController::class, 'createMfgChallan'])->name('old-jewellery-bags.mfg-challan');
Route::get('/old-jewellery-bags/{oldJewelleryBag}/mfg-challan-pdf',  [OldJewelleryBagController::class, 'mfgChallanPdf'])->name('old-jewellery-bags.mfg-challan-pdf');
Route::post('/old-jewellery-bags/{oldJewelleryBag}/ornament-receipt',     [OldJewelleryBagController::class, 'createOrnamentReceipt'])->name('old-jewellery-bags.ornament-receipt');
Route::get('/old-jewellery-bags/{oldJewelleryBag}/ornament-receipt-pdf',  [OldJewelleryBagController::class, 'ornamentReceiptPdf'])->name('old-jewellery-bags.ornament-receipt-pdf');
});


Route::prefix('customer-advances')->name('customer-advances.')
     ->middleware(['auth'])
     ->group(function () {
 
    // ── Voucher CRUD ─────────────────────────────────────────
    Route::get('/',                     [CustomerAdvanceController::class, 'index'])   ->name('index');
    Route::post('/',                    [CustomerAdvanceController::class, 'store'])   ->name('store');
    Route::get('/{customerAdvance}',    [CustomerAdvanceController::class, 'show'])    ->name('show');
    Route::put('/{customerAdvance}',    [CustomerAdvanceController::class, 'update'])  ->name('update');
    Route::delete('/{customerAdvance}', [CustomerAdvanceController::class, 'destroy'])->name('destroy');
 
    // ── Payments (child) ─────────────────────────────────────
    Route::post('/{customerAdvance}/payments',
        [CustomerAdvanceController::class, 'storePayment'])   ->name('payments.store');
 
    Route::put('/{customerAdvance}/payments/{payment}',
        [CustomerAdvanceController::class, 'updatePayment'])  ->name('payments.update');
 
    Route::delete('/{customerAdvance}/payments/{payment}',
        [CustomerAdvanceController::class, 'destroyPayment']) ->name('payments.destroy');
 
    // ── POS Receipt (opens in new tab, auto-prints) ──────────
    Route::get('/{customerAdvance}/payments/{payment}/receipt',
        [CustomerAdvanceController::class, 'printReceipt'])   ->name('payments.receipt');
 
    // ── Helpers ──────────────────────────────────────────────
    Route::get('/api/customers',        [CustomerAdvanceController::class, 'getCustomers'])  ->name('api.customers');
    Route::get('/api/next-voucher-no',  [CustomerAdvanceController::class, 'nextVoucherNo']) ->name('api.next-voucher-no');
});
Route::get('/credits/receipt/{payment}', [SaleController::class, 'printReceipt'])
    ->name('credits.receipt')->middleware('auth');

// ── Business Settings ──────────────────────────────────────────────────────
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get ('business',        [BusinessSettingController::class, 'index'])  ->name('business');
    Route::post('business/update', [BusinessSettingController::class, 'update']) ->name('business.update');
});
 
Route::get('uploads/{folder}/{filename}', function (string $folder, string $filename) {
    $filePath = base_path("uploads/{$folder}/{$filename}");
    if (!File::exists($filePath)) { abort(404); }
    return response()->file($filePath, ['Content-Type' => File::mimeType($filePath)]);
})->where('filename', '[^/]+');
 
Route::prefix('product-items')->name('product-items.')->middleware(['auth'])->group(function () {
 
    // Product Items index (grouped by product type)
    Route::get('/', [ProductItemsController::class, 'index'])
        ->name('index');
 
    // Product type detail — stock list + purchase split history
    Route::get('/{productType}', [ProductItemsController::class, 'show'])
        ->name('show');
 
    // AJAX: single stock item detail (for modal)
    Route::get('/stock/{stockItem}/detail', [ProductItemsController::class, 'stockItemDetail'])
        ->name('stock.detail');
 
    // AJAX: chart data for a product type
    Route::get('/{productType}/chart-data', [ProductItemsController::class, 'chartData'])
        ->name('chart-data');
});


Route::get('product-items/master/{pmId}/detail', [ProductItemsController::class, 'productMasterDetail'])
    ->name('product-items.master.detail');

// ── Expenses ──────────────────────────────────────────────────────────
Route::prefix('expenses')->name('expenses.')->group(function () {
    Route::get('/',                                      [ExpenseController::class, 'index'])->name('index');
    Route::post('/',                                     [ExpenseController::class, 'store'])->name('store');
    Route::put('/{expense}',                             [ExpenseController::class, 'update'])->name('update');
    Route::delete('/{expense}',                          [ExpenseController::class, 'destroy'])->name('destroy');
    Route::get('/next-expense-no',                       [ExpenseController::class, 'nextExpenseNo'])->name('api.next-expense-no');
 
    // Categories
    Route::get('/categories',                            [ExpenseController::class, 'categoriesIndex'])->name('categories.index');
    Route::post('/categories',                           [ExpenseController::class, 'categoryStore'])->name('categories.store');
    Route::put('/categories/{expenseCategory}',          [ExpenseController::class, 'categoryUpdate'])->name('categories.update');
    Route::delete('/categories/{expenseCategory}',       [ExpenseController::class, 'categoryDestroy'])->name('categories.destroy');
});

// ── Credit ledger ────────────────────────────────────
Route::prefix('credits')->name('credits.')->group(function () {
 
    // List all credits
    // Route::get('/',
    //     [App\Http\Controllers\SaleController::class, 'creditIndex']
    // )->name('index');
 
    // Collect payment against a specific credit
    Route::post('/{credit}/pay',
        [App\Http\Controllers\SaleController::class, 'collectPayment']
    )->name('pay');
 
});
 
// ── Customer credit summary (AJAX — used on POS create page) ─────────────
Route::get('/api/customer-credit-summary',
    [App\Http\Controllers\SaleController::class, 'getCustomerCreditSummary']
)->name('api.customer.credit.summary');
Route::get('/api/customer-credits', [SaleController::class, 'getCustomerCredits']);

Route::prefix('credits')->name('credits.')->group(function () {

    Route::get('/',                      [CreditController::class, 'index'])         ->name('index');

    // ✅ Static routes BEFORE wildcard routes
    Route::get('/receipt/{payment}',     [CreditController::class, 'printReceipt'])  ->name('receipt');

    // Wildcard routes after
    Route::get('/{credit}',              [CreditController::class, 'show'])          ->name('show');
    Route::post('/{credit}/pay',         [CreditController::class, 'collectPayment'])->name('pay');
    Route::get('/{credit}/history',      [CreditController::class, 'history'])       ->name('history');
});

// Use completely different URL — no conflict with sales group
Route::middleware(['auth'])->get('/api/customer-advance-balance', [SaleController::class, 'getCustomerAdvance'])->name('sales.customerAdvance');

Route::prefix('customer-ledger')->name('customer-ledger.')->middleware(['auth'])->group(function () {
    Route::get('/',                     [CustomerLedgerController::class, 'index'])->name('index');
    Route::get('/{contactId}',          [CustomerLedgerController::class, 'show'])->name('show');
    Route::get('/{contactId}/print',    [CustomerLedgerController::class, 'print'])->name('print');
    Route::get('/{contactId}/balance',  [CustomerLedgerController::class, 'balance'])->name('balance');
    Route::post('/manual',              [CustomerLedgerController::class, 'storeManual'])->name('store-manual');
    Route::delete('/manual/{id}',       [CustomerLedgerController::class, 'destroyManual'])->name('destroy-manual');
    Route::get('/api/customers',        [CustomerLedgerController::class, 'getCustomers'])->name('customers');
});

Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
    Route::get('/',        [App\Http\Controllers\ActivityLogController::class, 'index'])->name('index');
    Route::get('/{activityLog}', [App\Http\Controllers\ActivityLogController::class, 'show'])->name('show');
});


Route::middleware(['auth'])->prefix('customer-schemes')->name('customer_schemes.')->group(function () {

    Route::get   ('/',                             [CustomerSchemeController::class, 'index'])          ->name('index');
    Route::post  ('/',                             [CustomerSchemeController::class, 'store'])          ->name('store');
    Route::get   ('/{customerScheme}',             [CustomerSchemeController::class, 'show'])           ->name('show');
    Route::delete('/{customerScheme}',             [CustomerSchemeController::class, 'destroy'])        ->name('destroy');
    Route::post  ('/{customerScheme}/payment',     [CustomerSchemeController::class, 'recordPayment'])  ->name('payment');
    Route::post  ('/{customerScheme}/close-early', [CustomerSchemeController::class, 'closeEarly'])     ->name('close_early');
Route::get('/{customerScheme}/receipt',        [CustomerSchemeController::class, 'receipt'])        ->name('receipt');
    // AJAX helpers
    Route::get('/api/scheme-info/{goldScheme}',    [CustomerSchemeController::class, 'schemeInfo'])     ->name('scheme_info');
    Route::get('/api/gold-rate',                   [CustomerSchemeController::class, 'goldRateForDate'])->name('gold_rate');


Route::post('/{customerScheme}/close-full', [CustomerSchemeController::class, 'closeFull'])
    ->name('close_full');

    Route::post('/customer-schemes/{customerScheme}/close-full', 
    [CustomerSchemeController::class, 'closeFull'])
    ->name('customer_schemes.close_full');
  
});

