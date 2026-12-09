<?php

namespace App\Http\Requests;

use App\Enums\StageKey;
use Illuminate\Validation\Rule;

class HintRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return ['stage' => ['required', Rule::enum(StageKey::class)]];
    }
}
