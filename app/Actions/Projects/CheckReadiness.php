<?php

namespace App\Actions\Projects;

use App\Data\Projects\ReadinessCheckData;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;

readonly class CheckReadiness
{
    public function __construct(private RunnerEndpointResolver $endpoints)
    {
    }

    /** @return Collection<string, list<ReadinessCheckData>> keyed by project public id */
    public function handle(User $user): Collection
    {
        $runner = $this->endpoints->for($user) !== null;
        $model = $user->aiConnections()->exists();

        return $user->projects()
            ->withCount(['credentials', 'tokens as used_tokens_count' => fn ($tokens) => $tokens->whereNotNull('last_used_at')])
            ->get()
            ->mapWithKeys(fn (Project $project) => [$project->public_id => [
                new ReadinessCheckData('runner', 'Runner', 'Deploy the runner that drives the browser.', true, $runner),
                new ReadinessCheckData('model', 'AI model', 'Add a key for the model that does the testing.', true, $model),
                new ReadinessCheckData('account', 'Sign-in account', 'Without one, nothing behind your login is tested.', true, $project->credentials_count > 0),
                new ReadinessCheckData('instructions', 'Instructions', 'Tell the tester how to get around your app.', false, filled($project->instructions)),
                new ReadinessCheckData('deploy', 'Deploy trigger', 'Call it from your pipeline so merges are tested.', false, $project->used_tokens_count > 0),
            ]]);
    }
}
