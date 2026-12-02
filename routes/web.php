<?php

use Illuminate\Support\Facades\Route;
use SpbeBali\Changelog\Http\Controllers\ChangeLogController;
use SpbeBali\Changelog\Http\Middleware\Authorize;

Route::group([
    'prefix' => config('changelog.route.path', 'changelog'),
    'middleware' => array_merge((array) config('changelog.route.middleware', ['web']), [Authorize::class]),
    'as' => config('changelog.route.name', 'changelog.'),
], function () {
    Route::get('/', [ChangeLogController::class, 'index'])->name('index');
    Route::get('{changeLog}', [ChangeLogController::class, 'show'])->whereNumber('changeLog')->name('show');
});
