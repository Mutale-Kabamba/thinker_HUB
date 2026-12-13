<?php

use Illuminate\Support\Facades\Route;
use Thinker\JobModule\Http\Controllers\Api\ApplicationController;
use Thinker\JobModule\Http\Controllers\Api\DocumentController;
use Thinker\JobModule\Http\Controllers\Api\ListingController;
use Thinker\JobModule\Http\Controllers\Api\TrackingController;


Route::prefix(config('job-module.api.prefix', 'api/job-module'))
    ->middleware(config('job-module.api.middleware', ['api']))
    ->name('job-module.')
    ->group(function () {
        // Public
        Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
        Route::post('listings/{slug}/applications', [ApplicationController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('applications.store');
        Route::post('track', TrackingController::class)->middleware('throttle:20,1')->name('track');

        // Signed in
        Route::middleware(config('job-module.api.auth_middleware', ['auth']))->group(function () {
            Route::get('listings/pending', [ListingController::class, 'pending'])->name('listings.pending');
            Route::get('my/listings', [ListingController::class, 'mine'])->name('listings.mine');
            Route::post('listings', [ListingController::class, 'store'])->name('listings.store');
            Route::patch('listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->name('listings.update');
            Route::delete('listings/{listing}', [ListingController::class, 'destroy'])->whereNumber('listing')->name('listings.destroy');
            Route::post('listings/{listing}/approve', [ListingController::class, 'approve'])->whereNumber('listing')->name('listings.approve');
            Route::post('listings/{listing}/unpublish', [ListingController::class, 'unpublish'])->whereNumber('listing')->name('listings.unpublish');

            Route::get('listings/{listing}/applications', [ApplicationController::class, 'index'])->whereNumber('listing')->name('applications.index');
            Route::get('listings/{listing}/applications.csv', [DocumentController::class, 'csv'])->whereNumber('listing')->name('applications.csv');
            Route::get('listings/{listing}/documents.zip', [DocumentController::class, 'listingZip'])->whereNumber('listing')->name('listings.documents.zip');

            Route::get('applications/{application}', [ApplicationController::class, 'show'])->whereNumber('application')->name('applications.show');
            Route::patch('applications/{application}/status', [ApplicationController::class, 'updateStatus'])->whereNumber('application')->name('applications.status');
            Route::delete('applications/{application}', [ApplicationController::class, 'destroy'])->whereNumber('application')->name('applications.destroy');
            Route::get('applications/{application}/documents.zip', [DocumentController::class, 'applicationZip'])->whereNumber('application')->name('applications.documents.zip');
            Route::get('applications/{application}/documents/{document}', [DocumentController::class, 'show'])->whereNumber('application')->whereNumber('document')->name('documents.show');
        });

        // Public (after the static "pending" route so it doesn't swallow it)
        Route::get('listings/{slug}', [ListingController::class, 'show'])->name('listings.show');
    });
