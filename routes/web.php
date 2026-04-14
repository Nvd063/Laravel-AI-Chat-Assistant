<?php

use App\Livewire\ChatBot;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::get('/chat', ChatBot::class)->name('chat')->middleware(['auth']);

require __DIR__.'/settings.php';
