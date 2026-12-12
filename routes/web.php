<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/dashboard'));

Route::view('/login', 'auth.login')->name('login');

Route::view('/dashboard', 'dashboard')->name('dashboard');

Route::view('/categories', 'categories.index')->name('categories.index');
Route::view('/suppliers', 'suppliers.index')->name('suppliers.index');
Route::view('/items', 'items.index')->name('items.index');
Route::view('/transactions', 'transactions.index')->name('transactions.index');
Route::view('/users', 'users.index')->name('users.index');
Route::view('/admin/api-settings', 'admin.api-settings')->name('admin.api-settings');
