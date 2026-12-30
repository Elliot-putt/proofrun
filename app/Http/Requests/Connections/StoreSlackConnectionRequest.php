<?php

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

class StoreSlackConnectionRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['bot_token' => ['required', 'string', 'starts_with:xoxb-,xoxp-', 'max:255']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['bot_token.starts_with' => 'Paste a bot token (xoxb-) or a user token (xoxp-).'];
    }
}
