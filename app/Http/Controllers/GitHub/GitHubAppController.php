<?php

namespace App\Http\Controllers\GitHub;

use App\Actions\GitHub\BuildGitHubAppManifest;
use App\Actions\GitHub\RegisterGitHubApp;
use App\Http\Controllers\Controller;
use App\Http\Requests\GitHub\RegisterGitHubAppRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GitHubAppController extends Controller
{
    public function create(Request $request, BuildGitHubAppManifest $manifest): Response
    {
        $request->session()->put(RegisterGitHubAppRequest::STATE, $state = Str::random(40));

        return Inertia::render('GitHubApp/Create', $manifest->handle($state)->toArray());
    }

    public function store(RegisterGitHubAppRequest $request, RegisterGitHubApp $register): RedirectResponse
    {
        $register->handle($request->validated('code'));

        return to_route('connections.index')->with('status', 'GitHub App created. Connect your GitHub account next.');
    }
}
