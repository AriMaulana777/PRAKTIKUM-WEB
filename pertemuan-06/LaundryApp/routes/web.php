<?php

use App\Http\Controllers\BranchController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\EnsureBranchAccess;
use App\Livewire\Audit\Index as AuditIndex;
use App\Livewire\Branches\Form as BranchForm;
use App\Livewire\Branches\Index as BranchIndex;
use App\Livewire\Cash\Manager as CashManager;
use App\Livewire\Complaints\Create as ComplaintCreate;
use App\Livewire\Complaints\Index as ComplaintIndex;
use App\Livewire\Complaints\Show as ComplaintShow;
use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\Orders\Create as OrderCreate;
use App\Livewire\Orders\Index as OrderIndex;
use App\Livewire\Orders\Show as OrderShow;
use App\Livewire\PaymentMethods\Form as PaymentMethodForm;
use App\Livewire\PaymentMethods\Index as PaymentMethodIndex;
use App\Livewire\Payments\Form as PaymentForm;
use App\Livewire\Payments\Index as PaymentIndex;
use App\Livewire\BranchPrices\Form as BranchPriceForm;
use App\Livewire\BranchPrices\Index as BranchPriceIndex;
use App\Livewire\ServiceCategories\Form as ServiceCategoryForm;
use App\Livewire\ServiceCategories\Index as ServiceCategoryIndex;
use App\Livewire\Services\Form as ServiceForm;
use App\Livewire\Services\Index as ServiceIndex;
use App\Livewire\Users\Form as UserForm;
use App\Livewire\Users\Index as UserIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

/*
 | Semua halaman aplikasi adalah komponen Livewire. Controller hanya dipakai untuk
 | hal yang bukan halaman: ganti cabang, nota cetak, foto komplain (file privat), dan ekspor CSV.
 | Izin diperiksa di route (can:...) DAN di dalam komponen (Gate::authorize di boot()/aksi).
 */
Route::middleware(['auth', 'branch.active', EnsureBranchAccess::class])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branch.switch');

    // ---- Pertemuan 2: master data (owner + admin_cabang) dan pelanggan (semua role) ----
    // Setara Route::resource(...)->except(['show']); simpan/ubah/hapus ditangani komponen Livewire.
    Route::middleware('can:master.manage')->group(function () {
        Route::get('/service-categories', ServiceCategoryIndex::class)->name('service-categories.index');
        Route::get('/service-categories/create', ServiceCategoryForm::class)->name('service-categories.create');
        Route::get('/service-categories/{category}/edit', ServiceCategoryForm::class)->name('service-categories.edit');

        Route::get('/services', ServiceIndex::class)->name('services.index');
        Route::get('/services/create', ServiceForm::class)->name('services.create');
        Route::get('/services/{service}/edit', ServiceForm::class)->name('services.edit');

        Route::get('/branch-prices', BranchPriceIndex::class)->name('branch-prices.index');
        Route::get('/branch-prices/create', BranchPriceForm::class)->name('branch-prices.create');
        Route::get('/branch-prices/{price}/edit', BranchPriceForm::class)->name('branch-prices.edit');

        Route::get('/payment-methods', PaymentMethodIndex::class)->name('payment-methods.index');
        Route::get('/payment-methods/create', PaymentMethodForm::class)->name('payment-methods.create');
        Route::get('/payment-methods/{paymentMethod}/edit', PaymentMethodForm::class)->name('payment-methods.edit');
    });

    Route::middleware('can:customers.view')->group(function () {
        Route::get('/customers', CustomerIndex::class)->name('customers.index');
    });
    Route::middleware('can:customers.manage')->group(function () {
        Route::get('/customers/create', CustomerForm::class)->name('customers.create');
        Route::get('/customers/{customer}/edit', CustomerForm::class)->name('customers.edit');
    });

    // Cabang (tambahan di luar modul 2): hanya owner.
    Route::middleware('can:branches.manage')->group(function () {
        Route::get('/branches', BranchIndex::class)->name('branches.index');
        Route::get('/branches/create', BranchForm::class)->name('branches.create');
        Route::get('/branches/{branch}/edit', BranchForm::class)->name('branches.edit');
    });

    // ---- Pertemuan 3: order / POS & nota ----
    // 5 route order sesuai modul: index, create, store, show, print.
    // index/create/show = komponen Livewire; store & print = OrderController (endpoint HTTP).
    Route::get('/orders', OrderIndex::class)->name('orders.index')->middleware('can:orders.view');
    Route::get('/orders/create', OrderCreate::class)->name('orders.create')->middleware('can:orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store')->middleware('can:orders.create');
    Route::get('/orders/{order}', OrderShow::class)->name('orders.show')->middleware('can:orders.view');
    Route::get('/orders/{order}/print', [OrderController::class, 'print'])->name('orders.print')->middleware('can:orders.view');

    // ---- Pertemuan 4: produksi (papan kanban, detail, advance/regress, serah terima) ----
    // Halaman = ProductionController + Blade; perubahan status hanya lewat ItemStatusService.
    Route::middleware('can:production.view')->group(function () {
        Route::get('/production', [ProductionController::class, 'index'])->name('production.index');
        Route::get('/production/orders/{order}', [ProductionController::class, 'show'])->name('production.show');
    });
    Route::middleware('can:production.update')->group(function () {
        Route::post('/production/orders/{order}/items/{item}/advance', [ProductionController::class, 'advance'])
            ->name('production.advance')->scopeBindings();
        Route::post('/production/orders/{order}/items/{item}/regress', [ProductionController::class, 'regress'])
            ->name('production.regress')->scopeBindings();
    });
    Route::post('/production/orders/{order}/handover', [ProductionController::class, 'handover'])
        ->name('production.handover')->middleware('can:orders.handover');

    // ---- Pertemuan 5: pembayaran & kas ----
    Route::get('/payments', PaymentIndex::class)->name('payments.index')->middleware('can:payments.view');
    Route::get('/orders/{order}/payments/create', PaymentForm::class)->name('payments.create')->middleware('can:payments.create');
    Route::get('/cash', CashManager::class)->name('cash.index')->middleware('can:cash.manage');

    // ---- Pertemuan 6: laporan ----
    // Halaman = ReportController + Blade. Non-owner selalu terkunci ke cabang aktif;
    // by-branch (konsolidasi) khusus owner dan diperiksa di controller (403).
    Route::middleware('can:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/by-service', [ReportController::class, 'byService'])->name('by-service');
        Route::get('/by-payment-method', [ReportController::class, 'byPaymentMethod'])->name('by-payment-method');
        Route::get('/by-branch', [ReportController::class, 'byBranch'])->name('by-branch');
        Route::get('/receivables', [ReportController::class, 'receivables'])->name('receivables');
        Route::get('/{type}/export', [ReportController::class, 'export'])
            ->name('export')->middleware('can:reports.export')
            ->whereIn('type', array_keys(ReportController::TYPES));
    });

    // ---- Pertemuan 7: komplain, pengguna, audit ----
    Route::middleware('can:complaints.manage')->get('/complaints/create', ComplaintCreate::class)->name('complaints.create');
    Route::middleware('can:complaints.view')->group(function () {
        Route::get('/complaints', ComplaintIndex::class)->name('complaints.index');
        Route::get('/complaints/{complaint}', ComplaintShow::class)->name('complaints.show');
        Route::get('/complaints/{complaint}/photo', [ComplaintController::class, 'photo'])->name('complaints.photo');
    });

    Route::middleware('can:users.manage')->prefix('users')->name('users.')->group(function () {
        Route::get('/', UserIndex::class)->name('index');
        Route::get('create', UserForm::class)->name('create');
        Route::get('{user}/edit', UserForm::class)->name('edit');
    });

    Route::get('/audit', AuditIndex::class)->name('audit.index')->middleware('can:audit.view');
});

require __DIR__.'/auth.php';
