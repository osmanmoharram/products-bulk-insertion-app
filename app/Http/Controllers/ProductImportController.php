<?php

namespace App\Http\Controllers;

use App\Jobs\ExportProductsToCsvJob;
use App\Jobs\ImportProductsFromCsvJob;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ProductImportController extends Controller
{
    /**
     * Import products from CSV file
     */
    public function store(Request $request)
    {
        $filePath = storage_path('app/private/products/data.csv');

        // Dispatch the job for async processing
        ImportProductsFromCsvJob::dispatch($request->user()->id, $filePath);

        return response()->json([
            'message' => 'تم إرسال طلب استيراد المنتجات بنجاح. سيتم إعلامك عند الانتهاء.',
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
            return response()->json(['message' => 'عذراً، قالب الملف غير متوفر حالياً. يرجى المحاولة مرة أخرى لاحقاً أو التواصل مع الدعم الفني.'], 404);
        }

        return response()->download($filePath, 'products_template.csv');
    }

    

    /**
     * Get import history
     */
    public function history()
    {
        $activities = Activity::all();

        return response()->json($activities);
    }
}
