<?php

namespace App\Http\Controllers\Connections;

use App\Actions\Connections\ConnectCloudflareWithToken;
use App\Actions\Connections\DisconnectCloudflare;
use App\Http\Controllers\Controller;
use App\Http\Requests\Connections\StoreCloudflareTokenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CloudflareConnectionController extends Controller
{
    public function store(StoreCloudflareTokenRequest $request, ConnectCloudflareWithToken $connect): RedirectResponse
    {
        $connect->handle($request->user(), $request->validated('api_token'), $request->validated('account_id'));

        return back()->with('status', 'Cloudflare connected. Deploy your runner next.');
    }

    public function destroy(Request $request, DisconnectCloudflare $disconnect): RedirectResponse
    {
        $disconnect->handle($request->user()->cloudConnection);

        return back()->with('status', 'Cloudflare disconnected. The runner stays in your account until you delete it there.');
    }
}
