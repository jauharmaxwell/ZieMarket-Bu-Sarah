<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $stats = [
        'members' => Member::count(),
        'categories' => Category::count(),
        'products' => Product::count(),
        'users' => User::count(),
        'transactions' => Transaction::count(),
        'revenue' => (int) Transaction::where('status', 'completed')->sum('total_amount'),
    ];

    return view('dashboard', compact('stats'));
})->name('home');

Route::get('/members/api', [MemberController::class, 'api'])->name('members.api');
Route::resource('members', MemberController::class);

Route::get('/categories/api', [CategoryController::class, 'api'])->name('categories.api');
Route::resource('categories', CategoryController::class);

Route::get('/products/api', [ProductController::class, 'api'])->name('products.api');
Route::resource('products', ProductController::class);

Route::get('/users/api', [UserController::class, 'api'])->name('users.api');
Route::resource('users', UserController::class);

Route::get('/transactions/api', [TransactionController::class, 'api'])->name('transactions.api');
Route::post('/transactions/{transaction}/items', [TransactionController::class, 'addItem'])->name('transactions.items.store');
Route::delete('/transactions/{transaction}/items/{item}', [TransactionController::class, 'removeItem'])->name('transactions.items.destroy');
Route::resource('transactions', TransactionController::class)->except(['edit']);

Route::get('/reports', fn () => redirect()->route('reports.sales'))->name('reports.index');
Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
