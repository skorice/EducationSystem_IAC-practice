<?php

use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Авторизация
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth');

// Страницы авторизованной части системы
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return Inertia::render('Welcome');
    });

    Route::get('/organizations', function () {
        return Inertia::render('Organizations');
    });

    Route::get('/organizations/{id}', function ($id) {
        return Inertia::render('OrganizationCard', ['id' => $id]);
    });

    Route::get('/people', function () {
        return Inertia::render('People');
    });

    Route::get('/people/{id}', function ($id) {
        return Inertia::render('PersonCard', ['id' => $id]);
    });

    Route::get('/programs', function () {
        return Inertia::render('Programs');
    });

    Route::get('/programs/{id}', function ($id) {
        return Inertia::render('ProgramCard', ['id' => $id]);
    });

    Route::get('/groups', function () {
        return Inertia::render('Groups');
    });

    Route::get('/groups/{id}', function ($id) {
        return Inertia::render('GroupCard', ['id' => $id]);
    });

    Route::get('/notifications', function () {
        return Inertia::render('Notifications');
    });

    Route::get('/contracts', function () {
        return Inertia::render('Contracts');
    });

    Route::get('/contracts/{id}', function ($id) {
        return Inertia::render('ContractCard', ['id' => $id]);
    });

    Route::get('/administration', function () {
        return Inertia::render('Administration');
    })->middleware('admin');

    Route::get('/audit', function () {
        return Inertia::render('Audit');
    })->middleware('admin');
});
