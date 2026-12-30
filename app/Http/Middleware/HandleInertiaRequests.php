<?php

namespace App\Http\Middleware;

use App\Actions\Dashboard\BuildSidebarStatus;
use App\Data\Dashboard\SidebarData;
use App\Data\UserData;
use App\Integrations\GitHub\GitHubAppCredentials;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? UserData::fromModel($user) : null,
            ],
            'csrf_token' => csrf_token(),
            'sidebar' => fn (): ?SidebarData => $user ? app(BuildSidebarStatus::class)->handle($user) : null,
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'githubLogin' => fn (): bool => app(GitHubAppCredentials::class)->configured(),
            'ziggy' => fn (): array => [
                ...(new Ziggy())->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
