<?php

namespace App\Jobs;

use App\Models\Product;
use App\Enums\ActivityEvent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Notifications\ExportToCsvFileProcessNotification;

class ExportProductsToCsvJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $userId,
        public string $locale = 'ar'
    ) {}

    public function handle(): void
    {
        try {
            $user = \App\Models\User::findOrFail($this->userId);

            // Create export directory if it doesn't exist
            $exportPath = "exports/user-{$this->userId}";

            if (! Storage::disk('private')->exists($exportPath)) {
                Storage::disk('private')->makeDirectory($exportPath);
            }

            $filename = 'products-export-'.now()->format('Y_m_d_H_i_s').'.csv';
            $filePath = "{$exportPath}/{$filename}";

            // Initialize writer with headers
            $writer = SimpleExcelWriter::create(Storage::disk('private')->path($filePath));

            // Add header row
            $writer->addRow([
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
            ]);

            $totalExported = 0;

            Product::where('user_id', $this->userId)
                ->with(['translations', 'price'])
                ->chunk(1000, function ($products) use ($writer, &$totalExported) {
                    foreach ($products as $product) {
                        $arTranslation = $product->translations->where('locale', 'ar')->first();
                        $enTranslation = $product->translations->where('locale', 'en')->first();

                        $writer->addRow([
                            'sku' => $product->sku,
                            'name_ar' => $arTranslation?->name ?? '',
                            'name_en' => $enTranslation?->name ?? '',
                            'description_ar' => $arTranslation?->description ?? '',
                            'description_en' => $enTranslation?->description ?? '',
                            'price' => $product->price?->price ?? 0,
                            'tax_rate' => $product->price?->tax_rate ?? 0,
                            'currency' => ($product->price && $product->price->currency instanceof \BackedEnum) ? $product->price->currency->value : ($product->price->currency ?? 'USD'),
                            'length' => $product->length ?? '',
                            'height' => $product->height ?? '',
                            'weight' => $product->weight ?? 0,
                            'dimensions_unit' => ($product->dimensions_unit instanceof \BackedEnum) ? $product->dimensions_unit->value : ($product->dimensions_unit ?? ''),
                            'weight_unit' => ($product->weight_unit instanceof \BackedEnum) ? $product->weight_unit->value : ($product->weight_unit ?? ''),
                        ]);

                        $totalExported++;
                    }
                });

            $writer->close();

            // Log successful export
            $activityMessage = $this->locale === 'ar'
                ? "تم تصدير {$totalExported} منتج إلى CSV"
                : "Exported {$totalExported} products to CSV";

            // Notify user of successful export
            $user->notify(new ExportToCsvFileProcessNotification(
                success: true,
                message: $this->locale === 'ar'
                    ? "تم تصدير {$totalExported} منتج بنجاح"
                    : "Successfully exported {$totalExported} products",
                downloadUrl: Storage::url($filePath),
                totalExported: $totalExported,
                locale: $this->locale
            ));

            activity()
                ->causedBy($user)
                ->event(ActivityEvent::PRODUCT_EXPORT_SUCCESS->value)
                ->log($activityMessage);

        } catch (\Exception $e) {
            $message = $this->locale === 'ar'
                ? 'فشل العملية التصديرية: '.$e->getMessage()
                : 'Export job failed: '.$e->getMessage();
            activity()->log($message);

            // Notify user of failure
            $user = \App\Models\User::find($this->userId);
            if ($user) {
                $user->notify(new ExportToCsvFileProcessNotification(
                    success: false,
                    message: $this->locale === 'ar'
                        ? 'فشل عملية تصدير المنتجات. يرجى المحاولة مرة أخرى.'
                        : 'Product export failed. Please try again.',
                    downloadUrl: null,
                    totalExported: 0,
                    locale: $this->locale
                ));
            }

            throw $e;
        }
    }
}
