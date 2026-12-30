<?php

namespace App\Http\Controllers\Connections;

use App\Contracts\ModelCatalogue;
use App\Enums\AiProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AiModelController extends Controller
{
    public function __invoke(AiProvider $provider, ModelCatalogue $catalogue): JsonResponse
    {
        return response()->json($catalogue->modelsFor($provider));
    }
}
