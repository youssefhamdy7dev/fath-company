
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\CalculationsController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPaymentController;
use App\Http\Controllers\CustomerPurchaseController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FruitController;
use App\Http\Controllers\StrawberryBillController;
use App\Http\Controllers\StrawberryController;
use App\Http\Controllers\StrawberryCustomerLedgerController;
use App\Http\Controllers\StrawberryCustomerPaymentController;
use App\Http\Controllers\StrawberryCustomerPurchaseController;
use App\Http\Controllers\StrawberryTruckController;
use App\Http\Controllers\TruckController;


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Home Page
Route::view('/', 'home')->name('home');


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::prefix('auth')
    ->name('auth.')
    ->controller(AuthController::class)
    ->group(function () {

        // Login
        Route::get('login', 'showLoginForm')->name('login');
        Route::post('login', 'login')->name('login.submit');

        // Logout
        Route::post('logout', 'logout')->name('logout');

        // Password Reset
        Route::get('password-reset', 'showResetPasswordForm')->name('password');
        Route::post('password-reset', 'resetPassword')->name('password.reset');
    });


/*
|--------------------------------------------------------------------------
| Main Business Management
|--------------------------------------------------------------------------
*/

// Fruits
Route::resource('fruits', FruitController::class);

// Drivers
Route::resource('drivers', DriverController::class);

// Clients
Route::resource('clients', ClientController::class);

// Trucks
Route::resource('trucks', TruckController::class);

// Bills
Route::resource('bills', BillController::class);


/*
|--------------------------------------------------------------------------
| Employee Management
|--------------------------------------------------------------------------
*/

Route::resource('employees', EmployeeController::class);

Route::prefix('employees')
    ->name('employees.')
    ->controller(EmployeeController::class)
    ->group(function () {

        // Employee Holidays
        Route::post('{employee}/holidays', 'holidayAdd')
            ->name('holidayAdd');

        Route::delete('holidays/{holiday}', 'holidayDelete')
            ->name('holidayDelete');

        // Employee Withdrawals
        Route::post('{employee}/withdrawals', 'withdraw')
            ->name('withdraw');

        Route::delete('withdrawals/{withdrawal}', 'deleteWithdrawal')
            ->name('deleteWithdrawal');

        // Monthly Wage Management
        Route::post('{employee}/monthly-wage-preview', 'previewMonthlyWage')
            ->name('monthlyWage.preview');

        Route::post('{employee}/monthly-wage-store', 'storeMonthlyWage')
            ->name('monthlyWage');

        // Wage History
        Route::post('{employee}/clear-wages-history', 'clearWagesHistory')
            ->name('clearWagesHistory');
    });


/*
|--------------------------------------------------------------------------
| Customer Management
|--------------------------------------------------------------------------
*/

Route::resource('customers', CustomerController::class);

Route::prefix('customers')
    ->name('customers.')
    ->controller(CustomerController::class)
    ->group(function () {

        // Customer Reports
        Route::get('reports', 'reports')
            ->name('reports');

        // Individual Customer Information
        Route::get('{customer}/payments', 'payments')
            ->name('payments');

        Route::get('{customer}/purchases', 'purchases')
            ->name('purchases');
    });


/*
|--------------------------------------------------------------------------
| Customer Purchases
|--------------------------------------------------------------------------
*/

Route::prefix('customer-purchases')
    ->name('customer-purchases.')
    ->controller(CustomerPurchaseController::class)
    ->group(function () {

        // Create Purchase
        Route::post('store', 'store')
            ->name('store');

        // Update Purchase
        Route::post('update/{purchase}', 'update')
            ->name('update');

        // Delete Purchase
        Route::delete('delete/{purchase}', 'destroy')
            ->name('destroy');
    });


/*
|--------------------------------------------------------------------------
| Customer Payments
|--------------------------------------------------------------------------
*/

Route::prefix('customer-payments')
    ->name('customer-payments.')
    ->controller(CustomerPaymentController::class)
    ->group(function () {

        // Payment Dates
        Route::get('/', 'index')
            ->name('index');

        // Payments By Date
        Route::get('date/{date}', 'byDate')
            ->name('byDate');

        // Individual Payment Details
        Route::get('payment/{payment}', 'payment')
            ->name('payment');

        // Create Payment
        Route::post('store', 'store')
            ->name('store');

        // Update Payment
        Route::post('update/{payment}', 'update')
            ->name('update');

        // Delete Payment
        Route::delete('delete/{payment}', 'destroy')
            ->name('destroy');

        // Daily / Bulk Payments
        Route::get('daily/create', 'dailyCreate')
            ->name('daily.create');

        Route::post('daily/store', 'storeDaily')
            ->name('daily.store');

        Route::post('daily/balance', 'dailyBalance')
            ->name('daily.balance');
    });


/*
|--------------------------------------------------------------------------
| Strawberry Management
|--------------------------------------------------------------------------
*/

// Strawberry Dashboard / Main Page
Route::get('strawberry', [StrawberryController::class, 'index'])
    ->name('strawberry');

// Strawberry Customers
Route::get('strawberry-customers', [StrawberryController::class, 'strawberryIndex'])
    ->name('strawberry-customers');


/*
|--------------------------------------------------------------------------
| Strawberry Trucks & Bills
|--------------------------------------------------------------------------
*/

// Strawberry Trucks
Route::resource('strawberry-trucks', StrawberryTruckController::class)
    ->parameters(['strawberry-trucks' => 'truck']);

// Strawberry Bills
Route::resource('strawberry-bills', StrawberryBillController::class);


/*
|--------------------------------------------------------------------------
| Strawberry Customer Purchases
|--------------------------------------------------------------------------
*/

Route::prefix('strawberry-customer-purchases')
    ->name('strawberry-customer-purchases.')
    ->controller(StrawberryCustomerPurchaseController::class)
    ->group(function () {

        // Create Purchase
        Route::post('store', 'store')
            ->name('store');

        // Update Purchase
        Route::post('update/{purchase}', 'update')
            ->name('update');

        // Delete Purchase
        Route::delete('delete/{purchase}', 'destroy')
            ->name('destroy');
    });


/*
|--------------------------------------------------------------------------
| Strawberry Customer Payments
|--------------------------------------------------------------------------
*/

Route::prefix('strawberry-customer-payments')
    ->name('strawberry-customer-payments.')
    ->controller(StrawberryCustomerPaymentController::class)
    ->group(function () {

        // Payment Dates
        Route::get('/', 'index')
            ->name('index');

        // Payments By Date
        Route::get('date/{date}', 'byDate')
            ->name('byDate');

        // Individual Payment Details
        Route::get('payment/{payment}', 'payment')
            ->name('payment');

        // Create Payment
        Route::post('store', 'store')
            ->name('store');

        // Update Payment
        Route::post('update/{payment}', 'update')
            ->name('update');

        // Delete Payment
        Route::delete('delete/{payment}', 'destroy')
            ->name('destroy');

        // Daily / Bulk Payments
        Route::get('daily/create', 'dailyCreate')
            ->name('daily.create');

        Route::post('daily/store', 'storeDaily')
            ->name('daily.store');

        Route::post('daily/balance', 'dailyBalance')
            ->name('daily.balance');
    });


/*
|--------------------------------------------------------------------------
| Strawberry Customer Ledger
|--------------------------------------------------------------------------
*/

Route::get(
    'customers/{customer}/strawberry-purchases',
    [StrawberryCustomerLedgerController::class, 'purchases']
)->name('customers.strawberry-purchases');


/*
|--------------------------------------------------------------------------
| Dashboards & Additional Routes
|--------------------------------------------------------------------------
*/

// Regular Customer Payments Dashboard
Route::get(
    'payments-dashboard',
    [CustomerPaymentController::class, 'paymentsDashboard']
)->name('payments-dashboard');

// Strawberry Customer Payments Dashboard
Route::get(
    'strawberry-customer-payments/dashboard',
    [StrawberryCustomerPaymentController::class, 'paymentsDashboard']
)->name('strawberry-customer-payments.dashboard');

// Calculations for Trucks and Bills
Route::prefix('calculations')
    ->name('calculations.')
    ->controller(CalculationsController::class)
    ->group(function () {
        Route::get('/trucks', 'index')->name('trucks.index');
        Route::get('/trucks/data', 'data')->name('trucks.data');
    });
