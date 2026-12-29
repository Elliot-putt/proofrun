<?php

namespace App\Http\Controllers;

use App\Enums\AiProvider;
use App\Models\AiConnection;
use App\Services\Ai\ModelCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiConnectionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $provider = AiProvider::tryFrom((string) $request->input('provider'));

        $data = $request->validate([
            'provider' => ['required', Rule::enum(AiProvider::class)],
            'model' => ['required', 'string', 'max:200', 'regex:/^[A-Za-z0-9._:\/@-]+$/'],
            'api_key' => [Rule::requiredIf((bool) $provider?->needsKey()), 'nullable', 'string', 'max:4000'],
            'region' => [Rule::requiredIf((bool) $provider?->needsRegion()), 'nullable', 'regex:/^[a-z]{2}-[a-z]+-\d$/'],
        ]);

        $request->user()->aiConnections()->create($data);

        return back()->with('status', 'AI model added.');
    }

    public function destroy(Request $request, AiConnection $connection): RedirectResponse
    {
        abort_unless($connection->user_id === $request->user()->id, 404);

        $connection->delete();

        return back()->with('status', 'AI model removed.');
    }

    public function models(AiProvider $provider, ModelCatalogue $catalogue): JsonResponse
    {
        return response()->json($catalogue->modelsFor($provider));
    }
}
