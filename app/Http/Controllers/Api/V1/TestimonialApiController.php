<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TestimonialResource;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestimonialApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $testimonials = Testimonial::query()->active()->with(['company', 'project', 'avatar'])->get();

        return response()->json([
            'success' => true,
            'data' => TestimonialResource::collection($testimonials)->resolve($request),
        ]);
    }
}
