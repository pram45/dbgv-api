<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatabaseController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserManagementController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::view('/login', 'auth.login')->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'username' => ['required', 'string'],
        'password' => ['required', 'string'],
    ]);

    // 'is_active' ikut jadi syarat query: user nonaktif tidak bisa login web.
    // (Auth::attempt sendiri tidak memeriksa is_active, jadi syarat ini ditambahkan di sini.)
    if (Auth::attempt(array_merge($credentials, ['is_active' => true]))) {
        $request->session()->regenerate();

        return redirect()->route('database.index');
    }

    return back()->with('error', 'Username atau password salah.');
})->middleware('throttle:5,1');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/database', [DatabaseController::class, 'index'])->name('database.index');
    // URL dipertahankan '/dashboard-preview' dan '/entry-preview' supaya cocok dengan
    // tautan hardcode di sidebar GridVoice (url('/dashboard-preview') dst.).
    Route::get('/dashboard-preview', [DashboardController::class, 'index'])->name('dashboard.preview');
    Route::get('/entry-preview', [EntryController::class, 'create'])->name('entry.preview');
    Route::post('/entry', [EntryController::class, 'store'])->name('entry.store');
    // URL '/users-preview' dan '/profile-preview' cocok dengan tautan sidebar/navbar GridVoice.
    Route::get('/users-preview', [UserManagementController::class, 'index'])->name('users.preview');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    Route::get('/profile-preview', [ProfileController::class, 'index'])->name('profile.preview');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
