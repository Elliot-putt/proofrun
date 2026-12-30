<?php

namespace App\Data\Connections;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SlackConnectionData extends Data
{
    private const CREATE_APP_URL = 'https://api.slack.com/apps?new_app=1&manifest_json=%7B%22display_information%22%3A%7B%22name%22%3A%22Proofrun%22%2C%22description%22%3A%22Failed%20end-to-end%20tests%20after%20a%20deploy%22%7D%2C%22features%22%3A%7B%22bot_user%22%3A%7B%22display_name%22%3A%22Proofrun%22%2C%22always_online%22%3Afalse%7D%7D%2C%22oauth_config%22%3A%7B%22scopes%22%3A%7B%22bot%22%3A%5B%22chat%3Awrite%22%2C%22chat%3Awrite.public%22%2C%22channels%3Aread%22%2C%22groups%3Aread%22%5D%2C%22user%22%3A%5B%22chat%3Awrite%22%2C%22channels%3Aread%22%2C%22groups%3Aread%22%5D%7D%7D%7D';

    public function __construct(
        public ?string $workspace,
        public string $createAppUrl = self::CREATE_APP_URL,
    ) {
    }
}
