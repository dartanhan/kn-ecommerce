<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminSyncLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;

// 1. Home
Route::get('/', [HomeController::class, 'index'])->name('home');

// 2. Catálogo, Categorias e Busca
Route::get('/produtos', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/c/{slug}', [CatalogController::class, 'category'])->name('category.show');
Route::get('/busca', [CatalogController::class, 'search'])->name('search');

// 3. Página de Produto (PDP)
Route::get('/produto/{slugWithId}', [ProductController::class, 'show'])->name('product.show');
Route::get('/frete/simular', [ShippingController::class, 'simulate'])->name('shipping.simulate');

// 4. Carrinho
Route::get('/carrinho', [CartController::class, 'index'])->name('cart.index');
Route::post('/carrinho/adicionar', [CartController::class, 'add'])->name('cart.add');
Route::patch('/carrinho/atualizar', [CartController::class, 'update'])->name('cart.update');
Route::delete('/carrinho/remover', [CartController::class, 'remove'])->name('cart.remove');

// 5. Checkout
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

// 6. Autenticação e Verificação de E-mail
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate'])->name('login.store');
    Route::get('/cadastro', [AuthController::class, 'register'])->name('register');
    Route::post('/cadastro', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/recuperar-senha', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/recuperar-senha', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::get('/email/verificar/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/email/verificar', [AuthController::class, 'verificationNotice'])->name('verification.notice');
    Route::post('/email/reenviar', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:3,1')
        ->name('verification.send');

    Route::get('/minha-conta', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/minha-conta', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::get('/meus-pedidos', [AccountController::class, 'orders'])->name('account.orders');
});

Route::prefix('admin')->middleware(['auth', 'admin'])->name('admin.')->group(function () {
    Route::get('/clientes', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::patch('/clientes/{user}/bloquear', [AdminCustomerController::class, 'toggleBlock'])->name('customers.toggle-block');
    Route::patch('/clientes/{user}/verificar', [AdminCustomerController::class, 'verifyManually'])->name('customers.verify');
    Route::delete('/clientes/{user}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');

    Route::get('/sincronizacoes', [AdminSyncLogController::class, 'index'])->name('sync-logs.index');
    Route::post('/sincronizacoes/executar', [AdminSyncLogController::class, 'run'])->name('sync-logs.run');
});

// 7. Pedido Concluído e Acompanhamento
Route::get('/pedido/concluido', [OrderController::class, 'completed'])->name('order.completed');
Route::get('/pedido/acompanhamento', [OrderController::class, 'tracking'])->name('order.tracking');
Route::get('/pedido/status/{code}', [OrderController::class, 'status'])->name('order.status');
