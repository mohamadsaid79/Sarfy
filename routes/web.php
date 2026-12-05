<?php

use App\Http\Controllers\Auth\TelegramMagicLoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FamilyTransferController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurringBillController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
});

Route::get('/auth/telegram-login/{token}', TelegramMagicLoginController::class)
    ->name('telegram.magic-login');

Route::get('/reports/verify', [ReportController::class, 'verify'])
    ->name('reports.verify');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/expenses/{expense}/edit', [ExpenseController::class, 'edit'])->name('expenses.edit');
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::post('/wallets/{wallet}/deposit', [WalletController::class, 'deposit'])->name('wallets.deposit');
    Route::post('/wallets/exchange', [WalletController::class, 'exchange'])->name('wallets.exchange');
    Route::post('/wallets/{wallet}/default', [WalletController::class, 'setDefault'])->name('wallets.default');
    Route::delete('/wallets/transactions/{transaction}', [WalletController::class, 'destroyTransaction'])->name('wallets.transactions.destroy');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}/budget', [CategoryController::class, 'updateBudget'])->name('categories.budget');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/recurring', [RecurringBillController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringBillController::class, 'store'])->name('recurring.store');
    Route::post('/recurring/{recurringBill}/pay', [RecurringBillController::class, 'pay'])->name('recurring.pay');
    Route::post('/recurring/{recurringBill}/toggle', [RecurringBillController::class, 'toggle'])->name('recurring.toggle');
    Route::delete('/recurring/{recurringBill}', [RecurringBillController::class, 'destroy'])->name('recurring.destroy');

    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::post('/debts', [DebtController::class, 'store'])->name('debts.store');
    Route::post('/debts/{debt}/settle', [DebtController::class, 'settle'])->name('debts.settle');
    Route::delete('/debts/{debt}', [DebtController::class, 'destroy'])->name('debts.destroy');

    Route::get('/family-transfers', [FamilyTransferController::class, 'index'])->name('family-transfers.index');
    Route::post('/family-transfers', [FamilyTransferController::class, 'store'])->name('family-transfers.store');
    Route::get('/family-transfers/report', [FamilyTransferController::class, 'report'])->name('family-transfers.report');
    Route::get('/family-transfers/export-csv', [FamilyTransferController::class, 'exportCsv'])->name('family-transfers.export-csv');
    Route::delete('/family-transfers/{familyTransfer}', [FamilyTransferController::class, 'destroy'])->name('family-transfers.destroy');

    Route::get('/savings', [SavingsGoalController::class, 'index'])->name('savings.index');
    Route::post('/savings', [SavingsGoalController::class, 'store'])->name('savings.store');
    Route::post('/savings/{savingsGoal}/contribute', [SavingsGoalController::class, 'contribute'])->name('savings.contribute');
    Route::delete('/savings/{savingsGoal}', [SavingsGoalController::class, 'destroy'])->name('savings.destroy');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
    Route::get('/reports/statement', [ReportController::class, 'statement'])->name('reports.statement');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/telegram-link', [SettingsController::class, 'generateTelegramLink'])->name('settings.telegram-link');
    Route::delete('/settings/telegram-link', [SettingsController::class, 'unlinkTelegram'])->name('settings.telegram-unlink');
    Route::post('/settings/toggle-plan', [SettingsController::class, 'togglePlan'])->name('settings.toggle-plan');
    Route::post('/settings/update-rates', [SettingsController::class, 'updateRates'])->name('settings.update-rates');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
