<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Åpne sider
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/om-oss', [PageController::class, 'page'])->defaults('slug', 'om-oss')->name('about');
Route::get('/vedtekter', [PageController::class, 'page'])->defaults('slug', 'vedtekter')->name('statutes');
Route::get('/drusisk-tro', [PageController::class, 'faith'])->name('faith');
Route::get('/personvern', [PageController::class, 'page'])->defaults('slug', 'personvern')->name('privacy');
Route::get('/artikler', [PageController::class, 'articles'])->name('articles');
Route::get('/artikler/{article:slug}', [PageController::class, 'article'])->name('article');
Route::get('/artikler/{article:slug}/bilde', [PageController::class, 'articleImage'])->name('article.image');
Route::get('/arrangementer', [PageController::class, 'events'])->name('events');
Route::get('/arrangementer/{event}', [EventController::class, 'show'])->whereNumber('event')->name('event');
Route::get('/arrangementer/{event}/kalender.ics', [EventController::class, 'calendar'])->whereNumber('event')->name('event.calendar');
Route::get('/galleri', [GalleryController::class, 'index'])->name('gallery');
Route::get('/galleri/{album}', [GalleryController::class, 'show'])->whereNumber('album')->name('album');
Route::get('/galleri/bilde/{photo}', [GalleryController::class, 'photo'])->whereNumber('photo')->name('photo');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PageController::class, 'robots']);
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

Route::get('/passordlenke/{user}', [AuthController::class, 'showLinkReset'])->middleware('throttle:20,10')->name('password.link');
Route::post('/passordlenke/{user}', [AuthController::class, 'linkReset'])->middleware('throttle:10,10');

Route::middleware('auth')->group(function () {
    Route::post('/logg-ut', [AuthController::class, 'logout'])->name('logout');
    Route::get('/medlemmer', [PageController::class, 'members'])->name('members');
    Route::put('/arrangementer/{event}/pamelding', [EventController::class, 'join'])->name('event.join');
    Route::delete('/arrangementer/{event}/pamelding', [EventController::class, 'leave'])->name('event.leave');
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
    Route::get('/arrangementer/{event}/deltakere', [Admin\EventController::class, 'signups'])->name('events.signups');
    Route::resource('galleri', Admin\AlbumController::class)->except('show')->parameters(['galleri' => 'album'])->names('albums');
    Route::delete('/galleri/bilde/{photo}', [Admin\AlbumController::class, 'destroyPhoto'])->name('photos.destroy');
    Route::resource('timeplan', Admin\ActivityController::class)->except('show')->parameters(['timeplan' => 'activity'])->names('activities');

    Route::middleware('role:admin')->group(function () {
        Route::get('/medlemmer', [Admin\UserController::class, 'index'])->name('users');
        Route::get('/medlemmer/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::post('/medlemmer/{user}/fodselsnummer', [Admin\UserController::class, 'reveal'])->name('users.reveal');
        Route::post('/medlemmer/{user}/passordlenke', [Admin\UserController::class, 'passwordLink'])->name('users.password');
        Route::put('/medlemmer/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::delete('/medlemmer/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/sider', [Admin\PageController::class, 'index'])->name('pages');
        Route::get('/sider/{slug}', [Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::put('/sider/{slug}', [Admin\PageController::class, 'update'])->name('pages.update');
        Route::get('/logg', Admin\LogController::class)->name('log');
        Route::get('/meldinger', [Admin\MessageController::class, 'index'])->name('messages');
        Route::put('/meldinger/{message}', [Admin\MessageController::class, 'update'])->name('messages.update');
        Route::delete('/meldinger/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
    });
});
