<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use OpenApi\Generator;

class OpenApiController extends Controller
{
    public function generate(): Response|JsonResponse
    {
        try {
            $openapi = (new Generator)->generate([app_path('Http/Controllers')]);

            return response($openapi->toJson(), 200, ['Content-Type' => 'application/json']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
