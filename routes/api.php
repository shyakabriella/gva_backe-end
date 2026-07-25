<?php

use App\Http\Controllers\API\ApartmentHouseController;
use App\Http\Controllers\API\BookingRequestController;
use App\Http\Controllers\API\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public authentication routes
|--------------------------------------------------------------------------
*/

Route::controller(RegisterController::class)->group(function () {
    Route::post('/register', 'register');
    Route::post('/login', 'login');
});

/*
|--------------------------------------------------------------------------
| Public apartment website routes
|--------------------------------------------------------------------------
*/

Route::controller(ApartmentHouseController::class)
    ->prefix('apartment-houses')
    ->group(function () {
        Route::get('/public', 'publicIndex');

        Route::get('/public/{id}', 'publicShow')
            ->whereNumber('id');
    });

/*
|--------------------------------------------------------------------------
| Public booking request route
|--------------------------------------------------------------------------
*/

Route::post(
    '/booking-requests/public',
    [BookingRequestController::class, 'publicStore']
);

/*
|--------------------------------------------------------------------------
| Protected dashboard routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Authentication and profile
    |--------------------------------------------------------------------------
    */

    Route::controller(RegisterController::class)->group(function () {
        Route::get('/profile', 'profile');
        Route::post('/logout', 'logout');

        Route::post('/users', 'register');
    });


    /*
    |--------------------------------------------------------------------------
    | Apartment house management
    |--------------------------------------------------------------------------
    */

    Route::controller(ApartmentHouseController::class)
        ->prefix('apartment-houses')
        ->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');

            Route::post('/{id}/restore', 'restore')
                ->whereNumber('id');

            Route::delete('/{id}/force-delete', 'forceDelete')
                ->whereNumber('id');

            Route::get('/{id}', 'show')
                ->whereNumber('id');

            Route::put('/{id}', 'update')
                ->whereNumber('id');

            Route::patch('/{id}', 'update')
                ->whereNumber('id');

            Route::delete('/{id}', 'destroy')
                ->whereNumber('id');
        });

    /*
    |--------------------------------------------------------------------------
    | Booking request management
    |--------------------------------------------------------------------------
    */

    Route::controller(BookingRequestController::class)
        ->prefix('booking-requests')
        ->group(function () {
            Route::get('/', 'index');

            Route::get('/{id}', 'show')
                ->whereNumber('id');

            Route::patch('/{id}/status', 'updateStatus')
                ->whereNumber('id');
        });
});