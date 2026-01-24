<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class HistoryLogController extends Controller
{
    /**
     * Display a paginated list of all recorded activities.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $activities = Activity::query()
            ->where('causer_id', $request->user()->id)
            ->orWhere('subject_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->simplePaginate(50);

        return response()->json($activities);
    }
}
