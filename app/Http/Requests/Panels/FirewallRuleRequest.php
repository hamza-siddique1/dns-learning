<?php

namespace App\Http\Requests\Panels;

use App\Enums\FirewallAction;
use App\Http\Requests\LabInstanceRequest;
use Illuminate\Validation\Rule;

class FirewallRuleRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return [
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'action' => ['required', Rule::enum(FirewallAction::class)],
        ];
    }
}
