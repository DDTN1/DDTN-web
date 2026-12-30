<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Åpne sider
Route::get('/', [PageController::class, 'home'])->name('home');
Route::view('/om-oss', 'pages.about')->name('about');
Route::view('/drusisk-tro', 'pages.faith')->name('faith');
Route::view('/personvern', 'pages.privacy')->name('privacy');
Route::get('/artikler', [PageController::class, 'articles'])->name('articles');
Route::get('/artikler/{article:slug}', [PageController::class, 'article'])->name('article');
Route::get('/artikler/{article:slug}/bilde', [PageController::class, 'articleImage'])->name('article.image');
Route::get('/arrangementer', [PageController::class, 'events'])->name('events');
Route::get('/timeplan', [PageController::class, 'schedule'])->name('schedule');
Route::get('/kontakt', [PageController::class, 'contact'])->name('contact');
Route::post('/kontakt', [PageController::class, 'sendContact'])->middleware('throttle:5,10')->name('contact.send');
Route::get('/medlemmer/{user}', [PageController::class, 'member'])->whereNumber('user')->name('member');
Route::get('/medlemmer/{user}/bilde', [PageController::class, 'memberPhoto'])->whereNumber('user')->name('member.photo');

// Gamle adresser fra den første nettsiden
foreach (['index' => '/', 'om-oss' => '/om-oss', 'tro' => '/drusisk-tro', 'events' => '/arrangementer', 'timeplan' => '/timeplan', 'kontakt' => '/kontakt'] as $old => $new) {
    Route::permanentRedirect("/$old.html", $new);
}

Route::middleware('guest')->group(function () {
    Route::get('/logg-inn', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/logg-inn', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/bli-medlem', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/bli-medlem', [AuthController::class, 'register'])->middleware('throttle:5,10');
    Route::get('/glemt-passord', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/glemt-passord', [AuthController::class, 'sendReset'])->middleware('throttle:5,10')->name('password.email');
    Route::get('/nytt-passord/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/nytt-passord', [AuthController::class, 'reset'])->middleware('throttle:10,10')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logg-ut', [AuthController::class, 'logout'])->name('logout');
    Route::get('/medlemmer', [PageController::class, 'members'])->name('members');
    Route::get('/min-side', [AccountController::class, 'show'])->name('account');
    Route::get('/min-side/profil', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/min-side/profil', [AccountController::class, 'update'])->name('account.update');
    Route::put('/min-side/passord', [AccountController::class, 'password'])->middleware('throttle:10,10')->name('account.password');
    Route::get('/min-side/mine-data', [AccountController::class, 'export'])->name('account.export');
    Route::delete('/min-side', [AccountController::class, 'destroy'])->middleware('throttle:10,10')->name('account.destroy');
});

Route::middleware(['auth', 'role:editor'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::resource('artikler', Admin\ArticleController::class)->except('show')->parameters(['artikler' => 'article'])->names('articles');
    Route::resource('arrangementer', Admin\EventController::class)->except('show')->parameters(['arrangementer' => 'event'])->names('events');
    Route::resource('timeplan', Admin\ActivityController::class)->except('show')->parameters(['timeplan' => 'activity'])->names('activities');

    Route::middleware('role:admin')->group(function () {
        Route::get('/medlemmer', [Admin\UserController::class, 'index'])->name('users');
        Route::put('/medlemmer/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::delete('/medlemmer/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/meldinger', [Admin\MessageController::class, 'index'])->name('messages');
        Route::put('/meldinger/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
        Route::delete('/meldinger/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
    });
});
