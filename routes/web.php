<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Paud\PrintPaudReportController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;


Route::get('/', function () {
    return view('welcome');
});
Route::middleware(['auth'])->group(function () {
    Route::get('/paud/report/{report}/print', PrintPaudReportController::class)
        ->name('paud.report.print');
});

// Rute Demo 1-Klik (Kepala PAUD & Guru)
Route::get('/demo/{role}', function (string $role) {
    $email = $role === 'guru' ? 'demo.guru@raporpaud.id' : 'demo.kepala@raporpaud.id';
    $user = User::where('email', $email)->first();

    if (! $user) {
        return redirect('/app')->with('error', 'Akun demo belum disiapkan.');
    }

    Auth::login($user);
    request()->session()->regenerate();

    return redirect('/app/paud-demo-nusantara');
})->whereIn('role', ['kepala', 'guru'])->name('demo.login');

