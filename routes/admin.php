<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::view('dashboard', 'dashboard')
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::livewire('/posts/create', 'pages::post.create');
        Route::livewire('ebooks', 'pages::ebook.index')->name('ebooks');
        Route::livewire('ebooks/create', 'pages::ebook.create')->name('ebooks.create');
        Route::livewire('ebooks/{ebook}/edit', 'pages::ebook.edit')->name('ebooks.edit');
    });
});

require __DIR__ . '/settings.php';
