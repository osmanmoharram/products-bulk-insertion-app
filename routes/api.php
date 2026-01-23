<?php

use App\Http\Controllers\Auth\AuthenticatedUserController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ProductController;
use App\Jobs\ImportProductsFromCsvJob;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;

/** Authentication routes */
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', RegisteredUserController::class)->name('register');
    Route::post('/login', [AuthenticatedUserController::class, 'store'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthenticatedUserController::class, 'destroy'])->name('logout');
        Route::get('/profile', fn (Request $request) => $request->user())->name('profile');
    });
});

Route::middleware(['auth:sanctum'])->group(function () {
    /** Product routes */
    Route::apiResource('products', ProductController::class);

    /** Bulk products routes  */
    Route::prefix('/products/import')->name('products.import.')->group(function () {
        Route::post('/', function (Request $request) {
            $filePath = storage_path('app/private/products/data.csv');

            // Dispatch the job for async processing
            ImportProductsFromCsvJob::dispatch($request->user()->id, $filePath);

            return response()->json([
                'message' => 'تم إرسال طلب استيراد المنتجات بنجاح. سيتم إعلامك عند الانتهاء.',
                'job_dispatched' => true,
            ]);
        })->name('store');

        Route::get('/template', function () {
            $filePath = storage_path('app/public/products/tempate.csv');

            if (! file_exists($filePath)) {
                return response()->json(['message' => 'File not found'], 404);
            }

            return response()->download($filePath, 'template.csv');
        });

        Route::get('/export', function () {
            $headers = [
                'sku',
                'name_ar',
                'name_en',
                'description_ar',
                'description_en',
                'price',
                'tax_rate',
                'currency',
                'length',
                'height',
                'weight',
                'dimensions_unit',
                'weight_unit',
            ];

            $exampleRow = [
                'PROD-001',
                'آيفون 14 برو ماكس',
                'iPhone 14 pro max',
                'آخر إصدار من جوال آيفون بأحدث التقنيات',
                'Latest iPhone with the latest features',
                '1500.23',
                '15',
                'USD',
                '33.35',
                '153.65',
                '185',
                'cm',
                'g',
            ];

            $filename = 'products_template.csv';
            $handle = fopen('php://output', 'w');

            // Add BOM for proper UTF-8 handling in Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $headers);
            fputcsv($handle, $exampleRow);

            fclose($handle);

            return response('', 200)
                ->header('Content-Type', 'text/csv; charset=UTF-8')
                ->header('Content-Disposition', "attachment; filename=\"$filename\"");
        })->name('template');

        Route::get('/history', function () {
            $activities = Activity::all();

            return response()->json($activities);
        })->name('history');
    });
});

// Route::get('/v1/products', fn(Request $request) => $request->user());
// Route::post('/v1/products', fn(Request $request) => $request->user());
// Route::get('/v1/products/{id}', fn(Request $request) => $request->user());
// Route::put('/v1/products/{id}', fn(Request $request) => $request->user());
// Route::delete('/v1/products/{id}', fn(Request $request) => $request->user());
