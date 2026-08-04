<?php

use App\Http\Controllers\API\ApartmentHouseController;
use App\Http\Controllers\API\BookingRequestController;
use App\Http\Controllers\API\MenuCategoryController;
use App\Http\Controllers\API\MenuItemController;
use App\Http\Controllers\API\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public authentication routes
|--------------------------------------------------------------------------
*/

Route::controller(RegisterController::class)->group(function () {
    Route::post('/register', 'register')
        ->name('auth.register');

    Route::post('/login', 'login')
        ->name('auth.login');
});

/*
|--------------------------------------------------------------------------
| Public apartment website routes
|--------------------------------------------------------------------------
*/

Route::controller(ApartmentHouseController::class)
    ->prefix('apartment-houses')
    ->group(function () {
        Route::get('/public', 'publicIndex')
            ->name('apartment-houses.public.index');

        Route::get('/public/{id}', 'publicShow')
            ->whereNumber('id')
            ->name('apartment-houses.public.show');
    });

/*
|--------------------------------------------------------------------------
| Public booking request route
|--------------------------------------------------------------------------
*/

Route::post(
    '/booking-requests/public',
    [
        BookingRequestController::class,
        'publicStore',
    ]
)->name('booking-requests.public.store');

/*
|--------------------------------------------------------------------------
| Public complete restaurant menu
|--------------------------------------------------------------------------
|
| GET /api/restaurant-menu/public
|
| This route returns:
|
| - Active menu categories
| - Active and available menu items
| - Category information
| - Menu item images
| - Prices
| - Featured items
|
| This route uses the existing MenuCategoryController.
|
*/

Route::get(
    '/restaurant-menu/public',
    [
        MenuCategoryController::class,
        'publicMenu',
    ]
)->name('restaurant-menu.public');

/*
|--------------------------------------------------------------------------
| Public menu category read routes
|--------------------------------------------------------------------------
|
| Public routes:
|
| GET /api/menu-categories
| GET /api/menu-categories/{menu_category}
|
| Create, update and delete operations remain protected.
|
*/

Route::apiResource(
    'menu-categories',
    MenuCategoryController::class
)->only([
    'index',
    'show',
]);

/*
|--------------------------------------------------------------------------
| Public menu item read routes
|--------------------------------------------------------------------------
|
| Public routes:
|
| GET /api/menu-items
| GET /api/menu-items/{menu_item}
|
| Create, update and delete operations remain protected.
|
*/

Route::apiResource(
    'menu-items',
    MenuItemController::class
)->only([
    'index',
    'show',
]);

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
        Route::get('/profile', 'profile')
            ->name('auth.profile');

        Route::post('/logout', 'logout')
            ->name('auth.logout');

        /*
         * An authenticated administrator can create
         * another dashboard user.
         */
        Route::post('/users', 'register')
            ->name('users.store');
    });

    /*
    |--------------------------------------------------------------------------
    | Apartment house management
    |--------------------------------------------------------------------------
    */

    Route::controller(ApartmentHouseController::class)
        ->prefix('apartment-houses')
        ->group(function () {
            Route::get('/', 'index')
                ->name('apartment-houses.index');

            Route::post('/', 'store')
                ->name('apartment-houses.store');

            Route::post('/{id}/restore', 'restore')
                ->whereNumber('id')
                ->name('apartment-houses.restore');

            Route::delete(
                '/{id}/force-delete',
                'forceDelete'
            )
                ->whereNumber('id')
                ->name(
                    'apartment-houses.force-delete'
                );

            Route::get('/{id}', 'show')
                ->whereNumber('id')
                ->name('apartment-houses.show');

            Route::put('/{id}', 'update')
                ->whereNumber('id')
                ->name('apartment-houses.update');

            Route::patch('/{id}', 'update')
                ->whereNumber('id');

            Route::delete('/{id}', 'destroy')
                ->whereNumber('id')
                ->name('apartment-houses.destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Booking request management
    |--------------------------------------------------------------------------
    */

    Route::controller(BookingRequestController::class)
        ->prefix('booking-requests')
        ->group(function () {
            Route::get('/', 'index')
                ->name('booking-requests.index');

            Route::get('/{id}', 'show')
                ->whereNumber('id')
                ->name('booking-requests.show');

            Route::patch(
                '/{id}/status',
                'updateStatus'
            )
                ->whereNumber('id')
                ->name(
                    'booking-requests.update-status'
                );
        });

    /*
    |--------------------------------------------------------------------------
    | Protected menu category management
    |--------------------------------------------------------------------------
    |
    | Public:
    |
    | GET /api/menu-categories
    | GET /api/menu-categories/{menu_category}
    |
    | Protected:
    |
    | POST   /api/menu-categories
    | PUT    /api/menu-categories/{menu_category}
    | PATCH  /api/menu-categories/{menu_category}
    | DELETE /api/menu-categories/{menu_category}
    |
    */

    Route::apiResource(
        'menu-categories',
        MenuCategoryController::class
    )->only([
        'store',
        'update',
        'destroy',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Protected menu item management
    |--------------------------------------------------------------------------
    |
    | Public:
    |
    | GET /api/menu-items
    | GET /api/menu-items/{menu_item}
    |
    | Protected:
    |
    | POST   /api/menu-items
    | PUT    /api/menu-items/{menu_item}
    | PATCH  /api/menu-items/{menu_item}
    | DELETE /api/menu-items/{menu_item}
    |
    */

    Route::apiResource(
        'menu-items',
        MenuItemController::class
    )->only([
        'store',
        'update',
        'destroy',
    ]);
});