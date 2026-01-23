<?php

use App\Enums\Locale;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Spatie\SimpleExcel\SimpleExcelReader;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedUserController;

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
            $filePath = storage_path('app/public/products/data.csv');

            if (! file_exists($filePath)) {
                return response()->json(['message' => 'File not found'], 404);
            }

            $reader = SimpleExcelReader::create($filePath);
            $rows = $reader->getRows();

            $totalRowsCount = $rows->count();   
            $createdProductsCount = 0;
            $updatedProductsCount = 0;
            $failedProductsCount = 0;   

            $errors = [];   

            $rows
                ->map(fn ($row) => collect($row))
                ->each(function ($row) use ($request, $totalRowsCount, &$createdProductsCount, &$updatedProductsCount, &$failedProductsCount, &$errors) {
                    if (! $row->has('weight')) {
                        $failedProductsCount++;

                        $errors[] = [
                            'sku' => $row->get('sku'),
                            'message' => 'Weight is required',
                        ];

                        return;
                    }

                    if (! $row->has('weight_unit')) {
                        $failedProductsCount++;

                        $errors[] = [
                            'sku' => $row->get('sku'),
                            'message' => 'Weight unit is required',
                        ];

                        return;
                    }

                    if (! $row->has('length')) {
                        $failedProductsCount++;

                        $errors[] = [
                            'sku' => $row->get('sku'),
                            'message' => 'Length is required',
                        ];

                        return;
                    }

                    if (! $row->has('name_ar')) {
                        $failedProductsCount++;

                        $errors[] = [
                            'sku' => $row->get('sku'),
                            'message' => 'Arabic Name is required',
                        ];

                        return;
                    }

                    if (! $row->has('price')) {
                        $failedProductsCount++;

                        $errors[] = [
                            'sku' => $row->get('sku'),
                            'message' => 'Price is required',
                        ];

                        return;
                    }

                    if (! $row->has('currency')) {
                        $failedProductsCount++;

                        $errors[] = [
                            'sku' => $row->get('sku'),
                            'message' => 'Currency is required',
                        ];

                        return;
                    }

                    if (($product = Product::where('sku', $row->get('sku'))->first())) {
                        $updatedProductsCount++;

                        $product->update($row->only([
                            'length',
                            'height',
                            'weight',
                            'dimensions_unit',
                            'weight_unit',
                        ]));

                        $product->translations()->delete();

                        $translations = collect([
                            'locale' => Locale::AR->value,
                            'name' => $row->get('name_ar'),
                            'description' => $row->get('description_ar'),
                        ]);

                        if ($row->has('name_en')) {
                            $translations->push([
                                'locale' => Locale::EN->value,
                                'name' => $row->get('name_en'),
                                'description' => $row->get('description_en'),
                            ]);
                        }

                        $product->createTranslations($translations->toArray());

                        $product->price()->update([
                            'price' => $row->get('price'),
                            'currency' => $row->get('currency'),
                            'tax_rate' => $row->get('tax_rate'),
                        ]); 

                        return;
                    }

                    /** @var Product */
                    $product = Product::create([
                        ...$row->only([
                            'sku',
                            'length',
                            'height',
                            'weight',
                            'dimensions_unit',
                            'weight_unit',
                        ]),
                        'user_id' => $request->user()->id,
                    ]);

                    $product->user()->increment('products_count');

                    $translations = collect([
                        'locale' => Locale::AR->value,
                        'name' => $row->get('name_ar'),
                        'description' => $row->get('description_ar'),
                    ]);

                    if ($row->has('name_en')) {
                        $translations->push([
                            'locale' => Locale::EN->value,
                            'name' => $row->get('name_en'),
                            'description' => $row->get('description_en'),
                        ]);
                    }

                    $product->createTranslations($translations->toArray());

                    $product->createPrice([
                        'price' => $row->get('price'),
                        'currency' => $row->get('currency'),
                        'tax_rate' => $row->get('tax_rate'),
                    ]);

                    $product->user()->increment('products_count');

                    $createdProductsCount++;    
                });

            return response()->json([
                'message' => 'Products imported successfully',
                'total_rows_count' => $totalRowsCount,
                'created_products_count' => $createdProductsCount,
                'updated_products_count' => $updatedProductsCount,
                'failed_products_count' => $failedProductsCount,
                'errors' => $errors,
            ]);
        })->name('store');

        Route::get('/template', function () {

        })->name('template');

        Route::get('/history', function () {})->name('history');
    });
});

// Route::get('/v1/products', fn(Request $request) => $request->user());
// Route::post('/v1/products', fn(Request $request) => $request->user());
// Route::get('/v1/products/{id}', fn(Request $request) => $request->user());
// Route::put('/v1/products/{id}', fn(Request $request) => $request->user());
// Route::delete('/v1/products/{id}', fn(Request $request) => $request->user());
