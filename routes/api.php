<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\InfluencerController;
use App\Http\Controllers\Api\PlatformAccountController;
use App\Http\Controllers\Api\RegionController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\UserController;
use App\Models\Tier;
use Illuminate\Support\Facades\Route;

/*
| RBAC: setiap endpoint tulis dilindungi middleware `perm:<resource>,<action>`.
| Format permission = "{resource}.{action}", sama dengan isi tabel permissions.
*/

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // --- Manajemen user (permission user.*) ---
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/roles', [UserController::class, 'roles']);
    Route::middleware('perm:user,create')->post('/users', [UserController::class, 'store']);
    Route::middleware('perm:user,update')->put('/users/{user}', [UserController::class, 'update']);
    Route::middleware('perm:user,delete')->delete('/users/{user}', [UserController::class, 'destroy']);

    // --- Dashboard statistik & Master Tier ---
    Route::get('/stats/summary', [StatsController::class, 'summary']);
    Route::get('/tiers', fn () => response()->json([
        'data' => Tier::where('is_active', true)->orderBy('sort_order')->get(),
    ]));

    // --- Wilayah ---
    Route::get('/regions', [RegionController::class, 'index']);
    Route::middleware('perm:region,create')->post('/regions', [RegionController::class, 'store']);
    Route::middleware('perm:region,update')->put('/regions/{region}', [RegionController::class, 'update']);
    Route::middleware('perm:region,delete')->delete('/regions/{region}', [RegionController::class, 'destroy']);

    // --- Kategori ---
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::middleware('perm:category,create')->post('/categories', [CategoryController::class, 'store']);
    Route::middleware('perm:category,update')->put('/categories/{category}', [CategoryController::class, 'update']);
    Route::middleware('perm:category,delete')->delete('/categories/{category}', [CategoryController::class, 'destroy']);

    // --- Influencer ---
    Route::get('/influencers', [InfluencerController::class, 'index']);
    Route::get('/influencers/export', [InfluencerController::class, 'export'])->middleware('throttle:export');
    Route::get('/influencers/{influencer}', [InfluencerController::class, 'show']);
    Route::middleware('perm:influencer,create')->post('/influencers', [InfluencerController::class, 'store']);
    Route::middleware('perm:influencer,update')->put('/influencers/{influencer}', [InfluencerController::class, 'update']);
    Route::middleware('perm:influencer,delete')->delete('/influencers/{influencer}', [InfluencerController::class, 'destroy']);

    // --- Data akun per platform (data_x kanonik `x`, alias lama `twitter` tetap diterima) ---
    Route::prefix('/influencers/{influencer}/{platform}')
        ->whereIn('platform', ['instagram', 'tiktok', 'x', 'twitter', 'thread', 'youtube'])
        ->group(function () {
            Route::get('/', [PlatformAccountController::class, 'index']);
            // Nama permission = platform_data.* (lihat seed_rbac.sql & RbacSeeder).
            Route::middleware('perm:platform_data,create')->post('/', [PlatformAccountController::class, 'store']);
            Route::middleware('perm:platform_data,update')->put('/{account}', [PlatformAccountController::class, 'update']);
            Route::middleware('perm:platform_data,delete')->delete('/{account}', [PlatformAccountController::class, 'destroy']);
        });
});
