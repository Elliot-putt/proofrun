<?php

namespace App\Http\Controllers\Connections;

use App\Actions\Connections\RequestRunnerDeployment;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RunnerDeploymentController extends Controller
{
    public function store(Request $request, RequestRunnerDeployment $deploy): RedirectResponse
    {
        $deploy->handle($request->user()->cloudConnection);

        return back();
    }
}
