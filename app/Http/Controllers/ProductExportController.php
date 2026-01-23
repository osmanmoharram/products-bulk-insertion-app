<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Jobs\ExportProductsToCsvJob;

class ProductExportController extends Controller
{
    /**
     * Export products to CSV (async)
     */
    public function __invoke(Request $request)
    {
        $locale = $request->header('Accept-Language', 'ar');

        // Dispatch the job for async processing
        ExportProductsToCsvJob::dispatch($request->user()->id, $locale);

        return response()->json([
            'message' => $locale === 'ar'
                ? 'تم إرسال طلب تصدير المنتجات بنجاح. سيتم إعلامك عند الانتهاء.'
                : 'Product export request sent successfully. You will be notified when completed.',
            'job_dispatched' => true,
        ]);
    }
}
