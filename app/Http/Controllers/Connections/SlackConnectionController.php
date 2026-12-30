<?php

namespace App\Http\Controllers\Connections;

use App\Actions\Connections\ConnectSlack;
use App\Exceptions\ConnectionFailed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Connections\StoreSlackConnectionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SlackConnectionController extends Controller
{
    public function store(StoreSlackConnectionRequest $request, ConnectSlack $connect): RedirectResponse
    {
        try {
            $connect->handle($request->user(), $request->validated('bot_token'));
        } catch (ConnectionFailed $exception) {
            throw ValidationException::withMessages(['bot_token' => $exception->getMessage()]);
        }

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->slackConnection()->delete();

        return back();
    }
}
