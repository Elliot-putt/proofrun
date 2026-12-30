<?php

namespace App\Http\Controllers\Connections;

use App\Http\Controllers\Controller;
use App\Http\Requests\Connections\StoreAiConnectionRequest;
use App\Models\AiConnection;
use Illuminate\Http\RedirectResponse;

class AiConnectionController extends Controller
{
    public function store(StoreAiConnectionRequest $request): RedirectResponse
    {
        $request->user()->aiConnections()->create($request->validated());

        return back()->with('status', 'AI model added.');
    }

    public function destroy(AiConnection $connection): RedirectResponse
    {
        $connection->delete();

        return back()->with('status', 'AI model removed.');
    }
}
