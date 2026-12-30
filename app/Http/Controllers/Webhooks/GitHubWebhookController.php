<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\GitHub\HandleGitHubWebhook;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GitHubWebhookController extends Controller
{
    public function __invoke(Request $request, HandleGitHubWebhook $webhook): Response
    {
        $webhook->handle($request->header('X-GitHub-Event'), $request->json()->all());

        return response()->noContent();
    }
}
