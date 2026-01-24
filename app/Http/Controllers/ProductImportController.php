<?php

namespace App\Http\Controllers;

use App\Enums\ActivityEvent;
use Illuminate\Http\Request;
use App\Jobs\ImportProductsFromCsvJob;
use Illuminate\Support\Facades\Storage;

class ProductImportController extends Controller
{
    /**
     * Import products from CSV file
     */
    public function store(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:10240', // 10MB limit
        ]);

        $file = $request->file('import_file');

        if (! $this->fileHasValidTemplate($file)) {
            activity()
                ->by($request->user())
                ->event(ActivityEvent::PRODUCT_IMPORT_FAILED->value)
                ->createdAt(now())
                ->log(__('messages.log.product_import_failed.invalid_file_template'));

            return response()->json([
                'message' => __('messages.product_import_failed.invalid_file_template'),
            ], 400);
        }

        // Store file and get path
        $filePath = $file->storeAs('imports',
            uniqid().'_'.$file->getClientOriginalName(),
            'private'
        );

        // Dispatch the job for async processing
        ImportProductsFromCsvJob::dispatch($request->user()->id, $filePath);

        activity()
            ->by($request->user())
            ->event(ActivityEvent::PRODUCT_IMPORT_IN_PROGRESS->value)
            ->createdAt(now())
            ->log(__('messages.log.product_import_in_progress'));

        return response()->json([
            'message' => __('messages.product_import_in_progress'),
            'job_dispatched' => true,
        ]);
    }

    /**
     * Download CSV template
     */
    public function template(Request $request)
    {
        $filePath = Storage::disk('public')->path('products/template.csv');

        activity()
            ->by($request->user())
            ->event(ActivityEvent::PRODUCT_IMPORT_TEMPLATE_NOT_FOUND->value)
            ->createdAt(now())
            ->log(__('messages.log.product_import_template_not_found'));

        if (! file_exists($filePath)) {
            return response()->json([
                'message' => __('messages.product_import_template_not_found'),
            ], 404);
        }

        return response()->download($filePath, 'products-template.csv', [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products-template.csv"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function fileHasValidTemplate($file): bool
    {
        $header = str_getcsv(file($file->getRealPath())[0]);
        $requiredHeaders = ['sku', 'weight', 'weight_unit', 'name_ar', 'price', 'currency'];

        return empty(array_diff($requiredHeaders, $header));
    }
}
