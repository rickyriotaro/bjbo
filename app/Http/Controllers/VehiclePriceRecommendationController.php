<?php

namespace App\Http\Controllers;

use App\Http\Requests\VehiclePriceRecommendationRequest;
use App\Services\GeminiVehiclePriceRecommender;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class VehiclePriceRecommendationController extends Controller
{
    public function __invoke(
        VehiclePriceRecommendationRequest $request,
        GeminiVehiclePriceRecommender $recommender
    ): JsonResponse {
        try {
            return response()->json([
                'recommendation' => $recommender->recommend($request->validated()),
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
