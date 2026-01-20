<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\ProductController;

Route::get('/products'             ,[ProductController::class, 'index'])->name('products.index');
Route::post('/create-product'      ,[ProductController::class, 'store'])->name('product.store');
Route::get('/edit-product/{id}'    ,[ProductController::class, 'edit'])->name('product.edit');
Route::post('/update-product/{id}' ,[ProductController::class, 'update'])->name('product.update');
Route::post('/delete-product/{id}' ,[ProductController::class, 'destroy'])->name('product.delete');
