<?php

namespace App\Http\Requests\Runs;

use App\Data\Runs\RunFiltersData;
use Illuminate\Foundation\Http\FormRequest;

class RunIndexRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('pr')) {
            $this->merge(['pr' => $this->boolean('pr')]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'max:200'],
            'on' => ['nullable', 'in:created,started,finished'],
            'since' => ['nullable', 'in:24h,7d,30d'],
            'hour' => ['nullable', 'date'],
            'project' => ['nullable', 'string', 'max:40'],
            'q' => ['nullable', 'string', 'max:120'],
            'pr' => ['nullable', 'boolean'],
        ];
    }

    public function filters(): RunFiltersData
    {
        return new RunFiltersData(
            status: $this->validated('status'),
            on: $this->validated('on'),
            since: $this->validated('since'),
            hour: $this->validated('hour'),
            project: $this->validated('project'),
            q: $this->validated('q'),
            pr: $this->boolean('pr') ?: null,
        );
    }
}
