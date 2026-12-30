<?php

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

class StoreSlackConnectionRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['bot_token' => ['required', 'string', 'starts_with:xoxb-', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['bot_token.starts_with' => 'Paste the Bot User OAuth Token, which starts with xoxb-.'];
    }
}
