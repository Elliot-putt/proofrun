<?php

namespace App\Data\Connections;

use App\Enums\CloudAuthType;
use App\Enums\RunnerStatus;
use App\Models\CloudConnection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CloudConnectionData extends Data
{
    public function __construct(
        public CloudAuthType $authType,
        public ?string $accountId,
        public ?string $accountName,
        public RunnerStatus $runnerStatus,
        public ?string $runnerUrl,
        public ?string $runnerError,
    ) {
    }

    public static function fromModel(CloudConnection $connection): self
    {
        return new self(
            authType: $connection->auth_type,
            accountId: $connection->account_id,
            accountName: $connection->account_name,
            runnerStatus: $connection->runner_status,
            runnerUrl: $connection->runner_url,
            runnerError: $connection->runner_error,
        );
    }
}
