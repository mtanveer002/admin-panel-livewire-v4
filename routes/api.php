<?php

use App\Http\Controllers\Api\EbookController;
use Illuminate\Support\Facades\Route;

Route::get('/ebooks', [EbookController::class, 'index']);
