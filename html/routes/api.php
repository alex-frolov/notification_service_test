<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('notifications/batch', [NotificationController::class, 'batch']);
    Route::get('notifications/{subscriber_id}', [NotificationController::class, 'subscriberNotifications']);
    Route::get('jobs/{job_id}', [NotificationController::class, 'jobStatus']);
});
