<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

Route::get('plans', [PlanController::class, 'index']);

// Stripe webhook (no auth, signature verified in controller)
Route::post('webhooks/stripe', [WebhookController::class, 'handle']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);

    // Checkout
    Route::post('checkout', [CheckoutController::class, 'store']);

    // Subscription
    Route::get('subscription', [SubscriptionController::class, 'show']);
    Route::post('subscription/swap', [SubscriptionController::class, 'swap']);
    Route::post('subscription/cancel', [SubscriptionController::class, 'cancel']);
    Route::post('subscription/resume', [SubscriptionController::class, 'resume']);

    // Billing
    Route::get('billing', [BillingController::class, 'show']);
    Route::get('billing/portal', PortalController::class);

    // Invoices
    Route::get('invoices', [InvoiceController::class, 'index']);
    Route::get('invoices/{id}/download', [InvoiceController::class, 'download']);

    // Projects (with plan limit check on creation)
    Route::get('projects', [ProjectController::class, 'index']);
    Route::post('projects', [ProjectController::class, 'store'])
        ->middleware('check.plan.limit');
    Route::delete('projects/{id}', [ProjectController::class, 'destroy']);
});
