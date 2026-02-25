<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::view('dashboard', 'dashboard')
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::livewire('ebooks', 'pages::ebook.index')->name('ebooks');
        Route::livewire('ebooks/create', 'pages::ebook.create')->name('ebooks.create');
        Route::livewire('ebooks/{ebook}/edit', 'pages::ebook.edit')->name('ebooks.edit');

        Route::livewire('resources/categories', 'pages::resource-category.index')->name('resources.categories');
        Route::livewire('resources/categories/create', 'pages::resource-category.create')->name('resources.categories.create');
        Route::livewire('resources/categories/{category}/edit', 'pages::resource-category.edit')->name('resources.categories.edit');

        Route::livewire('resources', 'pages::resource.index')->name('resources');
        Route::livewire('resources/create', 'pages::resource.create')->name('resources.create');
        Route::livewire('resources/{resource}/edit', 'pages::resource.edit')->name('resources.edit');
    });
});

require __DIR__ . '/settings.php';
