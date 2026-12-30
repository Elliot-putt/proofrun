<?php

namespace App\Services\Instructions;

use App\Contracts\GitHubApi;
use App\Models\Project;
use Illuminate\Support\Str;

class RepositoryDigest
{
    private const LISTED_PATHS = 800;

    private const FILES = 24;

    private const PER_FILE = 6000;

    private const BUDGET = 70000;

    private const SKIPPED = '#(^|/)(vendor|node_modules|dist|build|public|storage|coverage|\.git)/|(^|/)\.env|secret|credential|\.(pem|key|lock|png|jpe?g|gif|svg|ico|woff2?|pdf|zip|map)$|-lock\.#i';

    private const WANTED = [
        '#^readme#i',
        '#(^|/)(routes?|router)(/|\.[a-z]+$)#i',
        '#(login|sign-?in|auth)[^/]*\.(vue|tsx|jsx|svelte|blade\.php|erb|html)$#i',
        '#(sidebar|navigation|navbar|nav|menu|layout)[^/]*\.(vue|tsx|jsx|svelte|blade\.php|erb|html)$#i',
        '#(^|/)(e2e|playwright|cypress)/.*\.(ts|js)$#i',
        '#(^|/)(package|composer)\.json$#',
        '#seeder[^/]*\.php$#i',
    ];

    public function __construct(private readonly GitHubApi $github)
    {
    }

    /** @return array{paths: list<string>, files: array<string, string>} */
    public function for(Project $project): array
    {
        $paths = collect($this->github->filePaths($project, $project->deploy_branch))
            ->reject(fn (string $path) => preg_match(self::SKIPPED, $path) === 1)
            ->values();

        $budget = self::BUDGET;
        $files = [];

        $chosen = collect(self::WANTED)
            ->flatMap(fn (string $pattern) => $paths->filter(fn (string $path) => preg_match($pattern, $path) === 1)->take(6))
            ->unique()
            ->take(self::FILES);

        foreach ($chosen as $path) {
            $content = $budget > 0 ? $this->github->fileContents($project, $path, $project->deploy_branch) : null;

            if ($content === null) {
                continue;
            }

            $files[$path] = Str::limit($content, min(self::PER_FILE, $budget), '');
            $budget -= Str::length($files[$path]);
        }

        return ['paths' => $paths->take(self::LISTED_PATHS)->all(), 'files' => $files];
    }
}
