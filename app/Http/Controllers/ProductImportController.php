<?php

namespace App\Http\Controllers;

use App\Jobs\ImportProductsFromCsvJob;
use Illuminate\Http\Request;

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

        if (! $this->fileIsValidCsvTemplate($file)) {
            activity()
                ->withProperties(['user_id' => $request->user()->id])
                ->log('file import failed: User uploaded a file with an invalid template for product import');

            return response()->json([
                'message' => __('messages.invalid_file_template'),
            ], 400);
        }

        // Store file and get path
        $filePath = $file->storeAs('imports',
            uniqid().'_'.$file->getClientOriginalName(),
            'private'
        );

        // Dispatch the job for async processing
        ImportProductsFromCsvJob::dispatch($request->user()->id, storage_path('app/'.$filePath));

        return response()->json([
            'message' => __('messages.file_import_success'),
            'job_dispatched' => true,
        ]);
    }

    /**
     * Download CSV template
     */
    public function template()
    {
        $filePath = storage_path('app/public/products/tempate.csv');

        if (! file_exists($filePath)) {
            return response()->json(['message' => __('messages.file_not_found')], 404);
        }

        return response()->download($filePath, 'products_template.csv');
    }

    private function fileIsValidCsvTemplate($file): bool
    {
        $header = str_getcsv(file($file->getRealPath())[0]);
        $requiredHeaders = ['sku', 'weight', 'weight_unit', 'name_ar', 'price', 'currency'];

        return empty(array_diff($requiredHeaders, $header));
    }
}
