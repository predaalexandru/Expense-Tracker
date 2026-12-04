<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationPreferenceController;
use App\Http\Controllers\RecurringTransactionController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\UserDeletionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/register', 'auth.register')->name('register');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::view('/reset-password/{token}', 'auth.reset-password')->name('password.reset');
});

Route::view('/email/verify', 'auth.verify-email')
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('/profile', 'profile')
    ->middleware('auth')
    ->name('profile.edit');

Route::view('/confirm-password', 'auth.confirm-password')
    ->middleware('auth')
    ->name('password.confirm');

Route::delete('/profile', [UserDeletionController::class, 'destroy'])
    ->middleware(['auth', 'password.confirm'])
    ->name('profile.destroy');

Route::patch('/profile/notification-preferences', [NotificationPreferenceController::class, 'update'])
    ->middleware('auth')
    ->name('profile.notification-preferences.update');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/reports', [FinancialReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [FinancialReportController::class, 'export'])->name('reports.export');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->whereNumber('transaction')->name('transactions.show');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->whereNumber('transaction')->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->whereNumber('transaction')->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->whereNumber('transaction')->name('transactions.destroy');
    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->whereNumber('transfer')->name('transfers.show');
    Route::get('/transfers/{transfer}/edit', [TransferController::class, 'edit'])->whereNumber('transfer')->name('transfers.edit');
    Route::put('/transfers/{transfer}', [TransferController::class, 'update'])->whereNumber('transfer')->name('transfers.update');
    Route::delete('/transfers/{transfer}', [TransferController::class, 'destroy'])->whereNumber('transfer')->name('transfers.destroy');
    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::get('/budgets/create', [BudgetController::class, 'create'])->name('budgets.create');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::get('/budgets/{budget}', [BudgetController::class, 'show'])->whereNumber('budget')->name('budgets.show');
    Route::get('/budgets/{budget}/edit', [BudgetController::class, 'edit'])->whereNumber('budget')->name('budgets.edit');
    Route::put('/budgets/{budget}', [BudgetController::class, 'update'])->whereNumber('budget')->name('budgets.update');
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->whereNumber('budget')->name('budgets.destroy');
    Route::get('/recurring-transactions', [RecurringTransactionController::class, 'index'])->name('recurring-transactions.index');
    Route::get('/recurring-transactions/create', [RecurringTransactionController::class, 'create'])->name('recurring-transactions.create');
    Route::post('/recurring-transactions', [RecurringTransactionController::class, 'store'])->name('recurring-transactions.store');
    Route::get('/recurring-transactions/{recurringTransaction}', [RecurringTransactionController::class, 'show'])->whereNumber('recurringTransaction')->name('recurring-transactions.show');
    Route::patch('/recurring-transactions/{recurringTransaction}/deactivate', [RecurringTransactionController::class, 'deactivate'])->whereNumber('recurringTransaction')->name('recurring-transactions.deactivate');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->whereNumber('category')->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{account}', [AccountController::class, 'show'])->whereNumber('account')->name('accounts.show');
    Route::get('/accounts/{account}/edit', [AccountController::class, 'edit'])->whereNumber('account')->name('accounts.edit');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->whereNumber('account')->name('accounts.update');
    Route::patch('/accounts/{account}/deactivate', [AccountController::class, 'deactivate'])->whereNumber('account')->name('accounts.deactivate');
    Route::patch('/accounts/{account}/reactivate', [AccountController::class, 'reactivate'])->whereNumber('account')->name('accounts.reactivate');
});
