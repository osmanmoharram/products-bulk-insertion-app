<?php

namespace App\Jobs;

use App\Enums\Unit;
use App\Models\User;
use App\Enums\Locale;
use App\Enums\Currency;
use App\Models\Product;
use App\Enums\ActivityEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Validator;
use Spatie\SimpleExcel\SimpleExcelReader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Notifications\ImportCsvFileProcessNotification;

class ImportProductsFromCsvJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes

    public function __construct(
        public int $userId,
        public string $filePath
    ) {}

    public function handle(): void
    {
        if (User::where('id', $this->userId)->doesntExist()) {
            $this->logFailure([
                'success' => false,
                'message' => __('messages.log.product_import_failed.user_not_found.label'),
                'errors' => [
                    'user' => __('messages.log.product_import_failed.user_not_found.error'),
                ],
            ], __('messages.product_import_failed.user_not_found'));

            return;
        }

        $fullPath = Storage::disk('private')->path($this->filePath);

        if (! file_exists($fullPath)) {
            $this->logFailure([
                'success' => false,
                'message' => __('messages.log.product_import_failed.file_not_found.label'),
                'errors' => [
                    'file' => __('messages.log.product_import_failed.file_not_found.error'),
                ],
            ], __('messages.product_import_failed.file_not_found'));

            return;
        }

        try {
            $reader = SimpleExcelReader::create($fullPath);
            $rows = $reader->getRows();

            $totalRowsCount = $rows->count();
            $createdProductsCount = 0;
            $updatedProductsCount = 0;
            $failedProductsCount = 0;
            $errors = [];

            $rows->each(function ($row, $index) use (
                &$createdProductsCount,
                &$updatedProductsCount,
                &$failedProductsCount,
                &$errors
            ) {
                $rowNumber = $index + 2; // +2 because index starts at 0 and we have headers

                $existingProduct = Product::where('sku', $row['sku'])->where('user_id', $this->userId)->first();

                $validator = Validator::make($row, [
                    'sku' => ['required', 'string', 'max:100', Rule::unique(Product::class, 'sku')->where('user_id', $this->userId)->ignore($existingProduct?->id)],
                    'weight' => ['required', 'numeric', 'min:0'],
                    'length' => ['nullable', 'numeric', 'min:0'],
                    'height' => ['nullable', 'numeric', 'min:0'],
                    'dimensions_unit' => ['nullable', Rule::in(Unit::forDimensions())],
                    'weight_unit' => ['required', Rule::in(Unit::forWeight())],
                    'name_ar' => ['required', 'string', 'max:255'],
                    'description_ar' => ['nullable', 'string', 'max:5000'],
                    'name_en' => ['nullable', 'string', 'max:255'],
                    'description_en' => ['nullable', 'string', 'max:5000'],
                    'price' => ['required', 'numeric', 'min:0'],
                    'currency' => ['required', Rule::in(Currency::cases())],
                    'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
                ]);

                if ($validator->fails()) {
                    $failedProductsCount++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'sku' => $row['sku'] ?? 'N/A',
                        'errors' => implode(', ', $validator->errors()->all()),
                    ];

                    return;
                }

                DB::transaction(function () use ($row, $existingProduct, &$createdProductsCount, &$updatedProductsCount) {
                    $product = $existingProduct;

                    if ($product) {
                        $updatedProductsCount++;
                        $product->update([
                            'weight' => $row['weight'],
                            'length' => $row['length'] ?? null,
                            'height' => $row['height'] ?? null,
                            'dimensions_unit' => $row['dimensions_unit'] ?? null,
                            'weight_unit' => $row['weight_unit'],
                        ]);

                        $this->createTranslations($product, $row);

                        $product->price()->update([
                            'price' => $row['price'],
                            'currency' => $row['currency'],
                            'tax_rate' => $row['tax_rate'] ?? 0,
                        ]);

                    } else {
                        // Create new product
                        $product = Product::create([
                            'sku' => $row['sku'],
                            'weight' => $row['weight'],
                            'length' => $row['length'] ?? null,
                            'height' => $row['height'] ?? null,
                            'dimensions_unit' => $row['dimensions_unit'] ?? null,
                            'weight_unit' => $row['weight_unit'],
                            'user_id' => $this->userId,
                        ]);

                        $product->user()->increment('products_count');
                        $createdProductsCount++;

                        $this->createTranslations($product, $row);

                        $product->price()->create([
                            'price' => $row['price'],
                            'currency' => $row['currency'],
                            'tax_rate' => $row['tax_rate'] ?? 0,
                        ]);
                    }
                });
            });

            // Log success
            $this->logSuccess([
                'success' => true,
                'message' => __('messages.log.product_import_success.label'),
                'data' => [
                    'total_rows' => $totalRowsCount,
                    'created' => $createdProductsCount,
                    'updated' => $updatedProductsCount,
                    'failed' => $failedProductsCount,
                    'errors' => $errors,
                ],
            ], __('messages.product_import_success.lebel'));

        } catch (\Exception $e) {
            $this->logFailure([
                'success' => false,
                'message' => __('messages.log.product_import_failed.label'),
                'errors' => [
                    'exception' => $e->getMessage(),
                ],
            ], __('messages.log.product_import_failed.label') . ': ' . $e->getMessage());
        } finally {
            // Clean up the uploaded file
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    private function createTranslations(Product $product, array $row): void
    {
        // Create or update Arabic translation
        $product->translations()->updateOrCreate(
            ['locale' => Locale::AR->value],
            [
                'name' => $row['name_ar'],
                'description' => $row['description_ar'] ?? null,
            ]
        );

        // Create or update English translation if provided
        if (! empty($row['name_en'])) {
            $product->translations()->updateOrCreate(
                ['locale' => Locale::EN->value],
                [
                    'name' => $row['name_en'],
                    'description' => $row['description_en'] ?? null,
                ]
            );
        }
    }

    private function logSuccess(array $data, string $notificationMessage): void
    {
        $user = \App\Models\User::find($this->userId);

        if ($user && $user->products()->exists()) {
            $user->notify(new ImportCsvFileProcessNotification($notificationMessage, true, $data));

            activity()
                ->causedBy($user)
                ->event(ActivityEvent::PRODUCT_IMPORT_SUCCESS->value)
                ->createdAt(now())
                ->log($notificationMessage);
        }
    }

    private function logFailure(array $data, string $notificationMessage): void
    {
        $user = \App\Models\User::find($this->userId);

        if ($user) {
            $user->notify(new ImportCsvFileProcessNotification($notificationMessage, false, $data));
        }

        activity()
            ->tap(function ($activity) use ($user) {
                $user ? $activity->causedBy($user) : $activity->causedByAnonymous();
            })
            ->event(ActivityEvent::PRODUCT_IMPORT_FAILED->value)
            ->createdAt(now())
            ->log($notificationMessage);
    }
}
