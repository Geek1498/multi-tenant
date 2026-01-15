<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\OrganizationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// API Version 1
Route::prefix('v1')->group(function () {

    // Health check endpoint (for testing)
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'message' => 'BizCore API is running',
            'version' => '1.0.0',
        ]);
    });

    // Public routes (no authentication required)
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    // Protected routes (authentication required)
    Route::middleware(['auth:sanctum'])->group(function () {

        // Auth endpoints that require authentication
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/refresh', [AuthController::class, 'refresh']);
            Route::get('/me', [AuthController::class, 'me']);
        });

        // Organization management routes
        Route::prefix('organizations')->group(function () {
            Route::get('/', [OrganizationController::class, 'index']);
            Route::post('/', [OrganizationController::class, 'store']);
            Route::post('/switch', [OrganizationController::class, 'switch']); // Dedicated switch endpoint
        });

        // User invitation routes (require tenancy)
        Route::prefix('invitations')->middleware('tenancy')->group(function () {
            Route::get('/', [InvitationController::class, 'index']);
            Route::post('/send', [InvitationController::class, 'send']);
            Route::post('/accept', [InvitationController::class, 'accept']);
        });

        // Tenant-scoped routes (require active organization context)
        // Apply tenancy middleware to enforce organization isolation
        Route::middleware(['tenancy'])->group(function () {

            // Customer management
            Route::apiResource('customers', CustomerController::class);

            // Product management
            Route::prefix('products')->group(function () {
                // Endpoints will be added in Step 4
                // GET    /api/v1/products
                // POST   /api/v1/products
                // GET    /api/v1/products/{id}
                // PUT    /api/v1/products/{id}
                // DELETE /api/v1/products/{id}
            });

            // Invoice management
            Route::prefix('invoices')->group(function () {
                // Endpoints will be added in Step 4
                // GET    /api/v1/invoices
                // POST   /api/v1/invoices
                // GET    /api/v1/invoices/{id}
                // PUT    /api/v1/invoices/{id}
                // DELETE /api/v1/invoices/{id}
                // POST   /api/v1/invoices/{id}/send
                // POST   /api/v1/invoices/{id}/mark-paid
                // GET    /api/v1/invoices/{id}/pdf
            });
        });
    });
});
