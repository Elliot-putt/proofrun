<?php

namespace App\Http\Controllers\Connections;

use App\Actions\Connections\DescribeCloudflareConnection;
use App\Actions\Connections\DescribeGitHubConnection;
use App\Actions\Connections\ListAiConnections;
use App\Actions\Connections\ListCloudflareAccounts;
use App\Data\Connections\AiProviderData;
use App\Data\Connections\SlackConnectionData;
use App\Enums\AiProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConnectionController extends Controller
{
    public function __invoke(
        Request $request,
        DescribeGitHubConnection $github,
        DescribeCloudflareConnection $cloudflare,
        ListCloudflareAccounts $accounts,
        ListAiConnections $aiConnections,
    ): Response {
        $user = $request->user();

        return Inertia::render('Connections/Index', [
            'github' => $github->handle($user),
            'cloudflare' => $cloudflare->handle($user),
            'cloudflareAccounts' => Inertia::defer(fn () => $accounts->handle($user->cloudConnection)),
            'slack' => new SlackConnectionData($user->slackConnection?->workspace),
            'providers' => AiProviderData::collect(AiProvider::cases()),
            'aiConnections' => $aiConnections->handle($user),
        ]);
    }
}
