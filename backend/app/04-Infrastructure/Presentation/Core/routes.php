<?php

declare(strict_types=1);

use App\Infrastructure\Presentation\Core\Http\Controllers;

Route::get('login', fn () => abort(404))->name('login');

Route::get('file/{uuid}.{extension}', [Controllers\FileController::class, 'show'])->name('file');

Route::group(['prefix' => 'api', 'middleware' => 'api'], function () {
    Route::get('health', [Controllers\HealthController::class, 'index']);
    Route::get('csrf', [Controllers\CsrfController::class, 'csrf']);
});
