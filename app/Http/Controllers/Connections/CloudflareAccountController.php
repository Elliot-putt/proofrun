<?php

namespace App\Http\Controllers\Connections;

use App\Actions\Connections\SwitchCloudflareAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Connections\UpdateCloudflareAccountRequest;
use Illuminate\Http\RedirectResponse;

class CloudflareAccountController extends Controller
{
    public function update(UpdateCloudflareAccountRequest $request, SwitchCloudflareAccount $switch): RedirectResponse
    {
        $switch->handle($request->user()->cloudConnection, $request->validated('account_id'));

        return back()->with('status', 'Account changed. Deploy your runner again.');
    }
}
