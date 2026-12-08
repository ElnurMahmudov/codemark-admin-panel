<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsApiController extends Controller
{
    public function track(Request $request): JsonResponse
    {
        $data = $request->validate([
            'url' => ['nullable', 'string', 'max:2048'],
            'referer' => ['nullable', 'string', 'max:2048'],
        ]);
        $visitable = SiteVisit::resolveVisitable($data['url'] ?? '/', publishedOnly: true);

        DB::transaction(function () use ($request, $visitable): void {
            SiteVisit::recordVisit($request, $visitable);
            $visitable?->increment('views_count');
        });

        return response()->json([
            'success' => true,
            'message' => 'Visit recorded',
        ]);
    }
}
