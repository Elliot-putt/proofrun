<?php

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

class StoreCloudflareTokenRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'api_token' => ['required', 'string', 'max:500'],
            'account_id' => ['nullable', 'string', 'size:32', 'alpha_num:ascii'],
        ];
    }
}
