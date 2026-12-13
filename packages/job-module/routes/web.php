<?php

use Illuminate\Support\Facades\Route;
use Thinker\JobModule\Http\Controllers\Api\DocumentController;

// Session-authenticated downloads for panel users (Filament, Blade). Same policies as the API.
Route::prefix(config('job-module.web.prefix', 'job-module'))
    ->middleware(config('job-module.web.middleware', ['web', 'auth']))
    ->name('job-module.web.')
    ->group(function () {
        Route::get('applications/{application}/documents/{document}', [DocumentController::class, 'show'])->whereNumber(['application', 'document'])->name('documents.show');
        Route::get('applications/{application}/documents.zip', [DocumentController::class, 'applicationZip'])->whereNumber('application')->name('applications.documents.zip');
        Route::get('listings/{listing}/documents.zip', [DocumentController::class, 'listingZip'])->whereNumber('listing')->name('listings.documents.zip');
        Route::get('listings/{listing}/applications.csv', [DocumentController::class, 'csv'])->whereNumber('listing')->name('applications.csv');
    });
