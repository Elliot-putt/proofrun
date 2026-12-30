<?php

namespace App\Http\Middleware;

use App\Integrations\GitHub\GitHubAppCredentials;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyGitHubSignature
{
    public function __construct(private readonly GitHubAppCredentials $credentials)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) $this->credentials->current()?->webhook_secret;
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        abort_unless(filled($secret) && hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 401);

        return $next($request);
    }
}
